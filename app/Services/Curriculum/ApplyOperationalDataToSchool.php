<?php

namespace App\Services\Curriculum;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * ApplyOperationalDataToSchool — يُنشئ البيانات التشغيلية القياسية لكل مدرسة جديدة:
 *   - المراحل (grades): ابتدائي/إعدادي/ثانوي.
 *   - الصفوف (classrooms): 12 صفًا بأسماء كنسية.
 *   - الأقسام (sections): أ/ب للابتدائي والإعدادي، علمي/أدبي للثانوي.
 *   - المواد (subjects): حسب المواصفات — 7 مواد لصفوف 1–9، 11 للأول الثانوي،
 *     علمي 8 + أدبي 7 للثاني/الثالث الثانوي، × فصلين دراسيين. + 4 مواد غير مفعّلة في السجل.
 *
 * تحسين الأداء: إدراج جماعي (bulk) بدل صف-بصف → ~8 استعلامات بدل ~250،
 * بحيث يكتمل ضمن مهلة دالة Vercel (لا 500 timeout).
 *
 * Idempotent: يتخطّى إن وُجدت مراحل للمدرسة. تُنفَّذ بـDB::table مع tenant_id صريح.
 */
class ApplyOperationalDataToSchool
{
    /** المراحل: code => [ar, en]. */
    private const STAGES = [
        'primary'     => ['المرحلة الابتدائية', 'Primary Stage'],
        'preparatory' => ['المرحلة الإعدادية', 'Preparatory Stage'],
        'secondary'   => ['المرحلة الثانوية', 'Secondary Stage'],
    ];

    /** الصفوف داخل كل مرحلة: stage_code => [ترتيب عربي، اسم إنجليزي مختصر]. */
    private const GRADES_PER_STAGE = [
        'primary'     => [['الأول','First'],['الثاني','Second'],['الثالث','Third'],['الرابع','Fourth'],['الخامس','Fifth'],['السادس','Sixth']],
        'preparatory' => [['الأول','First'],['الثاني','Second'],['الثالث','Third']],
        'secondary'   => [['الأول','First'],['الثاني','Second'],['الثالث','Third']],
    ];

    /** أسماء المواد ar => en. */
    private const SUBJECT_NAMES = [
        'القرآن الكريم' => 'Holy Quran', 'التربية الإسلامية' => 'Islamic Education',
        'اللغة العربية' => 'Arabic Language', 'اللغة الإنجليزية' => 'English Language',
        'الرياضيات' => 'Mathematics', 'العلوم' => 'Science', 'الاجتماعيات' => 'Social Studies',
        'الفيزياء' => 'Physics', 'الكيمياء' => 'Chemistry', 'الأحياء' => 'Biology',
        'الجغرافيا' => 'Geography', 'التاريخ' => 'History', 'المجتمع المدني' => 'Civil Society',
    ];

    /** المواد غير المفعّلة في السجل (is_active=false). */
    private const INACTIVE_SUBJECTS = [
        'التربية الفنية' => 'Art Education', 'التربية البدنية' => 'Physical Education',
        'الحاسوب' => 'Computer Science', 'السلوك' => 'Behavior',
    ];

    /** مواد صفوف 1–9 (7). */
    private const G19 = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'العلوم', 'الاجتماعيات'];
    /** مواد الأول الثانوي (11). */
    private const G10 = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الفيزياء', 'الكيمياء', 'الأحياء', 'الجغرافيا', 'التاريخ', 'المجتمع المدني'];
    /** علمي (8). */
    private const SCI = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الفيزياء', 'الكيمياء', 'الأحياء'];
    /** أدبي (7). */
    private const LIT = ['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الرياضيات', 'الجغرافيا', 'التاريخ'];

    private static function j(string $ar, string $en = ''): string
    {
        return json_encode(['ar' => $ar, 'en' => $en], JSON_UNESCAPED_UNICODE);
    }

    public function apply(Tenant $school): array
    {
        $tenantId = $school->id;
        $now = now();
        $report = ['stages' => 0, 'classrooms' => 0, 'sections' => 0, 'subjects' => 0, 'skipped' => 0];

        // Idempotency: إن وُجدت مراحل لهذه المدرسة، لا تفعل شيئاً.
        if (DB::table('grades')->where('tenant_id', $tenantId)->exists()) {
            $report['skipped'] = 1;
            return $report;
        }

        // 1) المراحل (grades) — 3 صفوف، insertGetId لكل واحد (نحتاج المعرّفات).
        $stageIds = [];
        $stageShort = ['primary' => 'الابتدائي', 'preparatory' => 'الإعدادي', 'secondary' => 'الثانوي'];
        foreach (self::STAGES as $code => [$ar, $en]) {
            $stageIds[$code] = DB::table('grades')->insertGetId([
                'tenant_id' => $tenantId, 'Name' => self::j($ar, $en), 'Notes' => null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $report['stages']++;
        }

        // 2) الصفوف (classrooms) — إدراج جماعي.
        $classroomRows = [];
        foreach (self::GRADES_PER_STAGE as $stageCode => $grades) {
            $stageId = $stageIds[$stageCode];
            $short = $stageShort[$stageCode];
            foreach ($grades as [$ordAr, $ordEn]) {
                $ar = 'الصف ' . $ordAr . ' ' . $short;
                $en = 'Grade ' . $ordEn . ' ' . ucfirst($stageCode);
                $classroomRows[] = [
                    'tenant_id' => $tenantId, 'Name_Class' => self::j($ar, $en),
                    'Grade_id' => $stageId, 'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }
        DB::table('classrooms')->insert($classroomRows);
        $report['classrooms'] = count($classroomRows);

        // جلب معرّفات الصفوف المُدرجة حديثاً (ترتيب واحد لكل Grade_id).
        $classrooms = DB::table('classrooms')->where('tenant_id', $tenantId)->orderBy('Grade_id')->orderBy('id')->get();
        // خريطة: (stageCode, ordinalIndex) => classroomId
        $clsMap = [];
        $stageOrdinals = ['primary' => self::GRADES_PER_STAGE['primary'], 'preparatory' => self::GRADES_PER_STAGE['preparatory'], 'secondary' => self::GRADES_PER_STAGE['secondary']];
        $byStage = $classrooms->groupBy(fn($c) => $c->Grade_id);
        foreach ($stageIds as $code => $sid) {
            $list = $byStage->get($sid, collect())->values();
            foreach ($list as $i => $c) {
                $clsMap[$code][$i] = $c->id; // i = 0-based ordinal
            }
        }

        // 3) الأقسام (sections) — إدراج جماعي. أ/ب لغير الثانوي، علمي/أدبي للثانوي.
        $sectionRows = [];
        foreach (self::GRADES_PER_STAGE as $stageCode => $grades) {
            $stageId = $stageIds[$stageCode];
            $isSec = ($stageCode === 'secondary');
            $secNames = $isSec
                ? [['علمي', 'Scientific'], ['أدبي', 'Literary']]
                : [['أ', 'A'], ['ب', 'B']];
            foreach ($clsMap[$stageCode] ?? [] as $cid) {
                foreach ($secNames as [$ar, $en]) {
                    $sectionRows[] = [
                        'tenant_id' => $tenantId, 'Name_Section' => self::j($ar, $en),
                        'Status' => 1, 'Grade_id' => $stageId, 'Class_id' => $cid,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        }
        DB::table('sections')->insert($sectionRows);
        $report['sections'] = count($sectionRows);

        // جلب معرّفات الأقسام: خريطة (classroomId, sectionAr) => sectionId.
        $sections = DB::table('sections')->where('tenant_id', $tenantId)->get();
        $secMap = [];
        foreach ($sections as $s) {
            $ar = json_decode($s->Name_Section, true)['ar'] ?? '';
            $secMap[$s->Class_id][$ar] = $s->id;
        }

        // 4) المواد (subjects) — حسب المواصفات، إدراج جماعي.
        $subjectRows = [];
        // مساعد: أضف مواد صف معين × فصلين.
        $addForClassroom = function (int $cid, ?int $stageId, array $ars, ?string $sectionAr = null) use (&$subjectRows, $tenantId, $now, $secMap) {
            $sectionId = null;
            if ($sectionAr !== null) {
                $sectionId = $secMap[$cid][$sectionAr] ?? null;
            }
            foreach ($ars as $ar) {
                $en = self::SUBJECT_NAMES[$ar] ?? $ar;
                foreach ([1, 2] as $term) {
                    $subjectRows[] = [
                        'tenant_id' => $tenantId, 'name' => self::j($ar, $en),
                        'grade_id' => $stageId, 'classroom_id' => $cid, 'section_id' => $sectionId,
                        'term' => $term, 'is_active' => true, 'teacher_id' => null,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        };

        // صفوف 1–9 (ابتدائي 0–5، إعدادي 0–2): 7 مواد × فصلين، بلا قسم.
        foreach (['primary', 'preparatory'] as $stageCode) {
            $stageId = $stageIds[$stageCode];
            foreach ($clsMap[$stageCode] ?? [] as $cid) {
                $addForClassroom($cid, $stageId, self::G19);
            }
        }
        // الأول الثانوي (secondary index 0): 11 مواد عامة × فصلين.
        $sec0 = $clsMap['secondary'][0] ?? null;
        if ($sec0) { $addForClassroom($sec0, $stageIds['secondary'], self::G10); }
        // الثاني/الثالث الثانوي (index 1, 2): علمي + أدبي.
        foreach ([1, 2] as $idx) {
            $cid = $clsMap['secondary'][$idx] ?? null;
            if (!$cid) continue;
            $addForClassroom($cid, $stageIds['secondary'], self::SCI, 'علمي');
            $addForClassroom($cid, $stageIds['secondary'], self::LIT, 'أدبي');
        }

        // 4 مواد غير مفعّلة في السجل (grade_id/classroom_id null، is_active=false).
        foreach (self::INACTIVE_SUBJECTS as $ar => $en) {
            $subjectRows[] = [
                'tenant_id' => $tenantId, 'name' => self::j($ar, $en),
                'grade_id' => null, 'classroom_id' => null, 'section_id' => null,
                'term' => 1, 'is_active' => false, 'teacher_id' => null,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }

        foreach (array_chunk($subjectRows, 120) as $chunk) {
            DB::table('subjects')->insert($chunk);
        }
        $report['subjects'] = count($subjectRows);

        return $report;
    }
}
