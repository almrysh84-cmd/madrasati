<?php

namespace App\Services\Curriculum;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * ApplyOperationalDataToSchool — يُنشئ البيانات التشغيلية القياسية لكل مدرسة:
 * المراحل (grades: ابتدائي/إعدادي/ثانوي) → الصفوف (classrooms) → الفصول (sections)
 * + المواد (subjects) لكل مرحلة.
 *
 * هذه هي الجداول التي تستخدمها نماذج الطلاب/المعلمين (Grade::all() ...).
 * تُطبَّق تلقائياً عند إنشاء مدرسة جديدة (عبر TenantCreated listener) فلا يحتاج
 * المدير لإدخالها يدوياً — فهي ثابتة من جذر المشروع.
 *
 * Idempotent: يتخطّى المنشأ مسبقاً (حسب tenant_id + الاسم).
 * تُنفَّذ بـDB::table مع tenant_id صريح لتجنّب global scope.
 */
class ApplyOperationalDataToSchool
{
    /** المراحل الدراسية (grades): الاسم العربي/الإنجليزي + الكود. */
    private const STAGES = [
        ['code' => 'primary',      'ar' => 'المرحلة الابتدائية',  'en' => 'Primary Stage'],
        ['code' => 'preparatory',  'ar' => 'المرحلة الإعدادية',  'en' => 'Preparatory Stage'],
        ['code' => 'secondary',    'ar' => 'المرحلة الثانوية',   'en' => 'Secondary Stage'],
    ];

    /** الصفوف داخل كل مرحلة: stage_code => [أرقام الصفوف]. */
    private const GRADES_PER_STAGE = [
        'primary'     => [1, 2, 3, 4, 5, 6],
        'preparatory' => [1, 2, 3],
        'secondary'   => [1, 2, 3],
    ];

    /** الفصول لكل صف: أ، ب. */
    private const SECTIONS = ['أ', 'ب'];

    /** المواد القياسية لكل مرحلة. */
    private const SUBJECTS_PER_STAGE = [
        'primary' => [
            'القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'الرياضيات',
            'العلوم', 'الدراسات الاجتماعية', 'اللغة الإنجليزية', 'التربية الفنية', 'التربية البدنية',
        ],
        'preparatory' => [
            'القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'الرياضيات',
            'العلوم', 'الدراسات الاجتماعية', 'اللغة الإنجليزية', 'الفيزياء', 'الكيمياء',
            'الأحياء', 'الجغرافيا', 'التاريخ', 'التربية البدنية',
        ],
        'secondary' => [
            'القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'الرياضيات',
            'اللغة الإنجليزية', 'الفيزياء', 'الكيمياء', 'الأحياء', 'الجغرافيا',
            'التاريخ', 'التربية البدنية', 'علم الاجتماع', 'الاقتصاد',
        ],
    ];

    private static function j(?string $ar, ?string $en = null): string
    {
        return json_encode(array_filter(['ar' => $ar, 'en' => $en], fn($v) => $v !== null), JSON_UNESCAPED_UNICODE);
    }

    public function apply(Tenant $school): array
    {
        $tenantId = $school->id;
        $now = now();
        $report = ['stages' => 0, 'classrooms' => 0, 'sections' => 0, 'subjects' => 0, 'skipped' => 0];

        // 1) المراحل (grades) — idempotent حسب (tenant_id, Name).
        $stageIds = []; // code => id
        foreach (self::STAGES as $s) {
            $nameJson = self::j($s['ar'], $s['en']);
            $existing = DB::table('grades')->where('tenant_id', $tenantId)->where('Name', $nameJson)->first();
            if ($existing) {
                $stageIds[$s['code']] = $existing->id;
                $report['skipped']++;
                continue;
            }
            $id = DB::table('grades')->insertGetId([
                'tenant_id'  => $tenantId,
                'Name'       => $nameJson,
                'Notes'      => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stageIds[$s['code']] = $id;
            $report['stages']++;
        }

        // خريطة كود المرحلة → الاسم العربي (بدون "المرحلة ").
        $stageArShort = [];
        foreach (self::STAGES as $s) {
            $stageArShort[$s['code']] = str_replace('المرحلة ', '', $s['ar']);
        }

        // 2) الصفوف (classrooms) داخل كل مرحلة.
        foreach (self::GRADES_PER_STAGE as $stageCode => $gradeNums) {
            $stageId = $stageIds[$stageCode] ?? null;
            if (!$stageId) { continue; }
            $stageLabel = $stageArShort[$stageCode] ?? '';
            foreach ($gradeNums as $n) {
                $ar = 'الصف ' . self::arabicOrdinal($n) . ' ' . $stageLabel;
                $en = 'Grade ' . $n . ' ' . ucfirst($stageCode);
                $nameJson = self::j($ar, $en);
                $existing = DB::table('classrooms')
                    ->where('tenant_id', $tenantId)->where('Grade_id', $stageId)
                    ->where('Name_Class', $nameJson)->exists();
                if ($existing) { $report['skipped']++; continue; }
                $classroomId = DB::table('classrooms')->insertGetId([
                    'tenant_id'  => $tenantId,
                    'Name_Class' => $nameJson,
                    'Grade_id'   => $stageId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $report['classrooms']++;

                // 3) الفصول (sections) داخل كل صف: أ، ب.
                foreach (self::SECTIONS as $secName) {
                    $secJson = self::j($secName);
                    $exSec = DB::table('sections')
                        ->where('tenant_id', $tenantId)->where('Class_id', $classroomId)
                        ->where('Name_Section', $secJson)->exists();
                    if ($exSec) { $report['skipped']++; continue; }
                    DB::table('sections')->insert([
                        'tenant_id'   => $tenantId,
                        'Name_Section'=> $secJson,
                        'Status'      => 1,
                        'Grade_id'    => $stageId,
                        'Class_id'    => $classroomId,
                        'created_at'  => $now, 'updated_at' => $now,
                    ]);
                    $report['sections']++;
                }
            }
        }

        // 4) المواد (subjects) لكل مرحلة — مرتبطة بالمرحلة (grade_id)، بلا صف/معلم محدد.
        foreach (self::SUBJECTS_PER_STAGE as $stageCode => $subjects) {
            $stageId = $stageIds[$stageCode] ?? null;
            if (!$stageId) { continue; }
            foreach ($subjects as $subjName) {
                $nameJson = self::j($subjName);
                $ex = DB::table('subjects')
                    ->where('tenant_id', $tenantId)->where('grade_id', $stageId)
                    ->where('name', $nameJson)->exists();
                if ($ex) { $report['skipped']++; continue; }
                DB::table('subjects')->insert([
                    'tenant_id'   => $tenantId,
                    'name'        => $nameJson,
                    'grade_id'    => $stageId,
                    'classroom_id'=> null,
                    'teacher_id'  => null,
                    'term'        => 1,
                    'created_at'  => $now, 'updated_at' => $now,
                ]);
                $report['subjects']++;
            }
        }

        return $report;
    }

    /** تحويل الرقم إلى ترتيب عربي (الأول، الثاني، ...). */
    private static function arabicOrdinal(int $n): string
    {
        $map = [1 => 'الأول', 2 => 'الثاني', 3 => 'الثالث', 4 => 'الرابع',
                5 => 'الخامس', 6 => 'السادس', 7 => 'السابع', 8 => 'الثامن',
                9 => 'التاسع', 10 => 'العاشر', 11 => 'الحادي عشر', 12 => 'الثاني عشر'];
        return $map[$n] ?? (string)$n;
    }
}
