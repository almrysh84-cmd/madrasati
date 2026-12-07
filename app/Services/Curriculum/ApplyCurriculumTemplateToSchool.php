<?php

namespace App\Services\Curriculum;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — تطبيق القالب المنهجي المركزي على مدرسة.
 *
 * تُستخدم عند:
 *  - إنشاء مدرسة جديدة (داخل DB::transaction من SchoolController).
 *  - إعادة التطبيق اليدوي من قبل المدير المركزي (super_admin).
 *
 * قواعد صارمة:
 *  - تضيف الناقص فقط؛ لا تحذف، لا تستبدل، لا تلمس درجات أو إسناد موجود.
 *  - لا تنشئ مسارات/شعب/مكونات تلقائياً.
 *  - كل صف له بنوده لكل فصل (term 1 + term 2) — لا وراثة بين الفصلين.
 *  - Idempotent: إعادة التطبيق تُنتج تقريراً بما أُضيف/تُخطّي.
 *
 * تُنفّذ بـ DB::table مع tenant_id صريح لتجنّب global scope (الصفوف المركزية
 * tenant_id NULL لا تُرى ضمن سياق مدرسة).
 */
final class ApplyCurriculumTemplateToSchool
{
    /** ينفّذ القالب على المدرسة. يُ假定 أن الاستدعاء ضمن DB::transaction. */
    public function apply(Tenant $school, array $options = []): array
    {
        $tenantId = $school->id;
        $report = [
            'tenant_id' => $tenantId,
            'stages' => ['created' => 0, 'skipped' => 0],
            'grades' => ['created' => 0, 'skipped' => 0],
            'subjects' => ['created' => 0, 'skipped' => 0],
            'academic_year' => ['created' => 0, 'skipped' => 0, 'name' => null],
            'terms' => ['created' => 0, 'skipped' => 0],
            'curriculum_items' => ['created' => 0, 'skipped' => 0],
        ];

        // المصدر: التعريف المركزي (CurriculumTemplateDefinition) — لا يعتمد على زرع
        // DB مركزي، فيعمل إنشاء المدرسة فوراً حتى قبل تشغيل الـSeeders.

        // 1) المراحل — من التعريف، مع تخطّي الموجود per-tenant.
        $stageByCode = []; // code => per_tenant_id
        $existingStages = DB::table('curriculum_stages')->where('tenant_id', $tenantId)->pluck('id', 'code');
        $stageInserts = [];
        foreach (CurriculumTemplateDefinition::stages() as $s) {
            if (isset($existingStages[$s['code']])) {
                $stageByCode[$s['code']] = $existingStages[$s['code']];
                $report['stages']['skipped']++;
            } else {
                $stageInserts[] = [
                    'tenant_id' => $tenantId, 'name' => $s['name'], 'code' => $s['code'], 'order' => $s['order'],
                    'created_at' => now(), 'updated_at' => now(),
                ];
                $report['stages']['created']++;
            }
        }
        if ($stageInserts) {
            DB::table('curriculum_stages')->insert($stageInserts);
            $stageByCode = DB::table('curriculum_stages')->where('tenant_id', $tenantId)->pluck('id', 'code');
        } else {
            $stageByCode = $existingStages;
        }

        // 2) الصفوف — من التعريف، مع ربط stage_id.
        $existingGrades = DB::table('curriculum_grades')->where('tenant_id', $tenantId)->pluck('id', 'code');
        $gradeInserts = [];
        foreach (CurriculumTemplateDefinition::grades() as $g) {
            if (isset($existingGrades[$g['code']])) {
                continue;
            }
            $stageId = $stageByCode[$g['stage']] ?? null;
            if ($stageId === null) {
                continue;
            }
            $gradeInserts[] = [
                'tenant_id' => $tenantId, 'stage_id' => $stageId,
                'name' => $g['name'], 'code' => $g['code'], 'order' => $g['order'],
                'created_at' => now(), 'updated_at' => now(),
            ];
            $report['grades']['created']++;
        }
        foreach ($existingGrades as $code => $id) {
            $report['grades']['skipped']++;
        }
        if ($gradeInserts) {
            DB::table('curriculum_grades')->insert($gradeInserts);
        }
        $gradeMap = DB::table('curriculum_grades')->where('tenant_id', $tenantId)->pluck('id', 'code'); // code => id

        // 3) دليل المواد — من التعريف (مع is_active).
        $existingSubjects = DB::table('curriculum_subjects')->where('tenant_id', $tenantId)->pluck('id', 'code');
        $subjectInserts = [];
        foreach (CurriculumTemplateDefinition::subjects() as $s) {
            if (isset($existingSubjects[$s['code']])) {
                $report['subjects']['skipped']++;
            } else {
                $subjectInserts[] = [
                    'tenant_id' => $tenantId, 'name' => $s['name'], 'code' => $s['code'], 'is_active' => $s['is_active'],
                    'created_at' => now(), 'updated_at' => now(),
                ];
                $report['subjects']['created']++;
            }
        }
        if ($subjectInserts) {
            DB::table('curriculum_subjects')->insert($subjectInserts);
        }
        $subjectMap = DB::table('curriculum_subjects')->where('tenant_id', $tenantId)->pluck('id', 'code'); // code => id

        // 4) العام الدراسي الافتراضي (حسب التاريخ الحالي) + الفصلان.
        $yearName = $options['academic_year_name'] ?? CurriculumTemplateDefinition::defaultAcademicYearName();
        $report['academic_year']['name'] = $yearName;
        $year = DB::table('academic_years')->where('tenant_id', $tenantId)->where('name', $yearName)->first();
        if ($year) {
            $report['academic_year']['skipped']++;
        } else {
            $start = now()->startOfYear()->addMonths(8); // ~أيلول
            $yearId = DB::table('academic_years')->insertGetId([
                'tenant_id'  => $tenantId,
                'name'       => $yearName,
                'start_date' => $start->toDateString(),
                'end_date'   => $start->copy()->addMonths(9)->toDateString(),
                'is_current' => true,
                'is_active'  => true,
                'is_closed'  => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $year = (object) ['id' => $yearId];
            $report['academic_year']['created']++;
        }

        // 5) الفصلان.
        $termIds = []; // order => id
        foreach (CurriculumTemplateDefinition::terms() as $t) {
            $term = DB::table('curriculum_terms')->where('tenant_id', $tenantId)
                ->where('academic_year_id', $year->id)->where('name', $t['name'])->first();
            if ($term) {
                $termIds[$t['order']] = $term->id;
                $report['terms']['skipped']++;
            } else {
                $id = DB::table('curriculum_terms')->insertGetId([
                    'tenant_id' => $tenantId, 'academic_year_id' => $year->id,
                    'name' => $t['name'], 'start_date' => null, 'end_date' => null,
                    'is_active' => false, 'order' => $t['order'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $termIds[$t['order']] = $id;
                $report['terms']['created']++;
            }
        }

        // 6) بنود المنهج: لكل (صف، مادة مفعّلة افتراضياً) × (فصل1، فصل2).
        //    المصدر: التعريف المركزي (لا يعتمد على زرع جداول القالب في DB).
        //    أداء: نبني المرشّحات دفعة واحدة، نستعلم الموجود دفعة واحدة،
        //    ثم نُدرج الناقص مجمّعاً (batch).
        $candidateRows = [];
        foreach (CurriculumTemplateDefinition::templateItems() as $ti) {
            $gradeId = $gradeMap[$ti['grade_code']] ?? null;
            $subjectId = $subjectMap[$ti['subject_code']] ?? null;
            if ($gradeId === null || $subjectId === null) {
                continue;
            }
            foreach ($termIds as $termId) {
                $candidateRows[] = [
                    'grade_id' => $gradeId, 'term_id' => $termId, 'subject_id' => $subjectId,
                    'is_active' => (bool) $ti['is_active_default'],
                ];
            }
        }

        $gradeIds = array_unique(array_column($candidateRows, 'grade_id'));
        $existing = DB::table('curriculum_items')
            ->where('tenant_id', $tenantId)
            ->where('academic_year_id', $year->id)
            ->whereIn('term_id', $termIds)
            ->whereIn('grade_id', $gradeIds)
            ->whereNull('track_id')
            ->select(['term_id', 'grade_id', 'subject_id'])
            ->get()
            ->keyBy(fn($r) => "{$r->grade_id}|{$r->term_id}|{$r->subject_id}");

        $toInsert = [];
        foreach ($candidateRows as $row) {
            $key = "{$row['grade_id']}|{$row['term_id']}|{$row['subject_id']}";
            if (isset($existing[$key])) {
                $report['curriculum_items']['skipped']++;
            } else {
                $toInsert[] = [
                    'tenant_id' => $tenantId,
                    'academic_year_id' => $year->id,
                    'term_id' => $row['term_id'],
                    'grade_id' => $row['grade_id'],
                    'track_id' => null,
                    'subject_id' => $row['subject_id'],
                    'is_active' => $row['is_active'],
                    'components_type' => 'single',
                    'notes' => null,
                    'created_at' => now(), 'updated_at' => now(),
                ];
                $report['curriculum_items']['created']++;
            }
        }
        foreach (array_chunk($toInsert, 200) as $chunk) {
            DB::table('curriculum_items')->insert($chunk);
        }

        return $report;
    }
}
