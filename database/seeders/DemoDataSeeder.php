<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Degree;
use App\Models\FeeAssignment;
use App\Models\FeeType;
use App\Models\Homework;
use App\Models\HomeworkQuestion;
use App\Models\My_Parent;
use App\Models\Period;
use App\Models\Question;
use App\Models\Quizze;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\Violation;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * DemoDataSeeder — بيانات تجريبية شاملة لاختبار كل الميزات الـ12.
 *
 * يُنشئ (يمنياً، قابل لإعادة التشغيل — updateOrInsert/firstOrCreate):
 *  - بيانات مرجعية (مراحل/صفوف/شعب/مواد/معلمون/أولياء) إن لم تكن موجودة.
 *  - شعبة demo: section_id=5 (الرابع، المرحلة الأساسية العليا).
 *  - 20 طالباً + 6 أولياء أمور + 3 معلمين + 6 مواد.
 *  - درجات (student_grades): 6 مواد × فصلين لكل طالب (للميزة 6 + 10).
 *  - حضور: 5 أيام لكل طالب (للميزة 4 + 11).
 *  - استحقاقات رسوم: سنوي + شهري لكل طالب (للميزة 1).
 *  - مخالفات: ~10 موزّعة (للميزة 2).
 *  - جدول حصص: section 5 × 6 فترات × 5 أيام (للميزة 3).
 *  - واجبات: 3 واجبات بأسئلة (للواجبات).
 *  - اختبار: 1 اختبار بـ5 أسئلة + درجات (للميزة الاختبارات).
 *  - قيم حقول مخصصة لكل طالب (للميزة 5).
 *  - سنوات دراسية: 2024/2025 (حالية) + 2025/2026 (للميزة 10).
 *  - إشعارات للمدير (للميزة 8).
 *
 * التشغيل: php artisan db:seed --class=DemoDataSeeder
 * البيانات موسومة ببادئة demo_ في البريد لتسهيل الحذف لاحقاً.
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_SECTION_ID = 5;      // الرابع — المرحلة الأساسية العليا
    private const DEMO_GRADE_ID   = 3;
    private const DEMO_CLASSROOM_ID = 5;
    private const ACADEMIC_YEAR = '2024/2025';
    private const STUDENT_COUNT = 20;

    public function run(): void
    {
        try { DB::statement(DB::getDriverName() === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=0;' : "SET session_replication_role = 'replica'"); } catch (\Throwable $e) { /* Neon: permission denied for session_replication_role — proceed without FK disabling */ };
        // Multi-School: اجبر كل البيانات على tenant_id=1 (المدرسة الافتراضية)
        \App\Traits\BelongsToTenant::forceTenant(1);
        $this->seedReferenceData();
        $this->callFeatureSeeders();
        $teacherIds = $this->seedTeachers();
        $subjectIds = $this->seedSubjects($teacherIds);
        $parentIds  = $this->seedParents();
        $studentIds = $this->seedStudents($parentIds);
        $this->seedGrades($studentIds, $subjectIds, $teacherIds);
        $this->seedAttendance($studentIds, $teacherIds);
        $this->seedFees($studentIds);
        $this->seedViolations($studentIds);
        $this->seedTimetable($teacherIds, $subjectIds);
        $this->seedHomeworks($subjectIds, $teacherIds);
        $this->seedQuiz($studentIds, $subjectIds, $teacherIds);
        $this->seedCustomFieldValues($studentIds);
        $this->seedAcademicYears();
        $this->seedNotifications();
        // backfill أي صفوف مرجعية أُنشئت بـ DB::table بدون tenant_id → tenant_id=1
        foreach (['grades','classrooms','sections'] as $t) {
            DB::table($t)->whereNull('tenant_id')->update(['tenant_id' => 1]);
        }
        \App\Models\Traits\BelongsToTenant::forceTenant(null);
        try { DB::statement(DB::getDriverName() === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=1;' : "SET session_replication_role = 'origin'"); } catch (\Throwable $e) { /* ignored */ };

        $this->command->info('DemoDataSeeder: تم إنشاء البيانات التجريبية بنجاح (tenant_id=1).');
        $this->command->info('طلاب demo: ' . count($studentIds) . ' في الشعبة ' . self::DEMO_SECTION_ID);
        $this->command->info('للدخول كولي أمر: demo_parent_1@madrasati.app / 12345678');
        $this->command->info('للحذف لاحقاً: DELETE FROM students WHERE email LIKE "demo_%";');
    }

    // ============== 1. بيانات مرجعية (إن لم تكن موجودة) ==============
    private function seedReferenceData(): void
    {
        // الجنس
        DB::table('genders')->updateOrInsert(['id' => 1], ['Name' => 'ذكر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('genders')->updateOrInsert(['id' => 2], ['Name' => 'أنثى', 'created_at' => now(), 'updated_at' => now()]);
        // الجنسية
        DB::table('nationalities')->updateOrInsert(['id' => 1], ['Name' => json_encode(['ar' => 'يمني', 'en' => 'Yemeni'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
        // فصائل الدم
        foreach (['O+','A+','B+','AB+','O-','A-','B-','AB-'] as $i => $b) {
            DB::table('type__bloods')->updateOrInsert(['id' => $i + 1], ['Name' => $b, 'created_at' => now(), 'updated_at' => now()]);
        }
        // الديانات
        DB::table('religions')->updateOrInsert(['id' => 1], ['Name' => 'مسلم', 'created_at' => now(), 'updated_at' => now()]);
        // التخصصات
        foreach (['اللغة العربية','الرياضيات','العلوم','اللغة الإنجليزية','التربية الإسلامية','الاجتماعيات'] as $i => $s) {
            DB::table('specializations')->updateOrInsert(['id' => $i + 1], ['Name' => $s, 'created_at' => now(), 'updated_at' => now()]);
        }
        // المراحل
        $grades = [1 => 'الروضة', 2 => 'المرحلة الأساسية الدنيا', 3 => 'المرحلة الأساسية العليا', 4 => 'المرحلة الثانوية'];
        foreach ($grades as $id => $name) {
            DB::table('grades')->updateOrInsert(['id' => $id], ['Name' => json_encode(['ar' => $name, 'en' => $name], JSON_UNESCAPED_UNICODE), 'Notes' => '', 'created_at' => now(), 'updated_at' => now()]);
        }
        // الصفوف
        $classrooms = [1 => ['الروضة 2',1], 2 => ['الأول',2], 3 => ['الثاني',2], 4 => ['الثالث',2], 5 => ['الرابع',3], 6 => ['الخامس',3], 7 => ['السادس',3], 8 => ['السابع',3], 9 => ['الثامن',3], 10 => ['التاسع',3], 11 => ['الأول الثانوي',4], 12 => ['الثاني العلمي',4]];
        foreach ($classrooms as $id => [$name, $gid]) {
            DB::table('classrooms')->updateOrInsert(['id' => $id], ['Name_Class' => json_encode(['ar' => $name, 'en' => $name], JSON_UNESCAPED_UNICODE), 'Grade_id' => $gid, 'created_at' => now(), 'updated_at' => now()]);
        }
        // الشعب (واحد لكل صف)
        for ($c = 1; $c <= 12; $c++) {
            DB::table('sections')->updateOrInsert(['id' => $c], [
                'Name_Section' => json_encode(['ar' => 'أ', 'en' => 'A'], JSON_UNESCAPED_UNICODE),
                'Status' => 1, 'Grade_id' => $classrooms[$c][1], 'Class_id' => $c,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function callFeatureSeeders(): void
    {
        // ضمان وجود فترات/أنواع رسوم/أنواع مخالفات/حقول مخصصة
        foreach ([FeeTypeSeeder::class, ViolationTypeSeeder::class, PeriodSeeder::class, CustomFieldSeeder::class] as $cls) {
            with(new $cls)->run();
        }
        // ضمان مستخدم مدير
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@madrasati.app'],
            ['name' => 'المدير', 'password' => Hash::make('12345678'), 'created_at' => now(), 'updated_at' => now()]
        );
    }

    // ============== 2. المعلمون ==============
    private function seedTeachers(): array
    {
        $teachers = [
            [1, 'أحمد المريش', 'اللغة العربية'],
            [2, 'فاطمة الصلوي', 'الرياضيات'],
            [3, 'سالم الحدّاد', 'العلوم'],
        ];
        $ids = [];
        foreach ($teachers as [$specId, $name, $specName]) {
            $t = Teacher::firstOrCreate(
                ['email' => 'demo_teacher_' . $specId . '@madrasati.app'],
                ['name' => $name, 'password' => Hash::make('12345678'), 'Specialization_id' => $specId, 'Gender_id' => ($specId % 2) + 1, 'Joining_Date' => '2020-09-01', 'Address' => 'تعز']
            );
            $ids[$specId] = $t->id;
        }
        return $ids;
    }

    // ============== 3. المواد (للشعبة demo) ==============
    private function seedSubjects(array $teacherIds): array
    {
        $subjects = [
            ['القرآن الكريم', 1], ['اللغة العربية', 1], ['الرياضيات', 2],
            ['العلوم', 3], ['اللغة الإنجليزية', 2], ['التربية الإسلامية', 1],
        ];
        $ids = [];
        foreach ($subjects as $i => [$name, $tKey]) {
            $s = \App\Models\Subject::firstOrCreate(
                ['name' => json_encode(['ar' => $name, 'en' => $name], JSON_UNESCAPED_UNICODE), 'grade_id' => self::DEMO_GRADE_ID, 'classroom_id' => self::DEMO_CLASSROOM_ID],
                ['term' => 1, 'teacher_id' => $teacherIds[$tKey]]
            );
            $ids[$i + 1] = $s->id;
        }
        return $ids;
    }

    // ============== 4. أولياء الأمور ==============
    private function seedParents(): array
    {
        $names = ['عبدالله المخلافي', 'محمد الأغبري', 'علي القباطي', 'حسن الشرعبي', 'يوسف الحيمي', 'صالح الأهدل'];
        $ids = [];
        foreach ($names as $i => $name) {
            $p = My_Parent::firstOrCreate(
                ['email' => 'demo_parent_' . ($i + 1) . '@madrasati.app'],
                [
                    'password' => Hash::make('12345678'),
                    'Name_Father' => $name, 'National_ID_Father' => '0' . str_pad((string)(1000 + $i), 10, '0'),
                    'Passport_ID_Father' => 'P' . (2000 + $i), 'Phone_Father' => '07' . str_pad((string)(700000 + $i), 8, '0'),
                    'Job_Father' => 'موظف', 'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => ($i % 4) + 1,
                    'Religion_Father_id' => 1, 'Address_Father' => 'تعز - مشرعة وحدنان',
                    'Name_Mother' => 'أم ' . $name, 'National_ID_Mother' => '0' . str_pad((string)(3000 + $i), 10, '0'),
                    'Passport_ID_Mother' => 'PM' . (4000 + $i), 'Phone_Mother' => '07' . str_pad((string)(800000 + $i), 8, '0'),
                    'Job_Mother' => 'ربة منزل', 'Nationality_Mother_id' => 1, 'Blood_Type_Mother_id' => (($i + 2) % 4) + 1,
                    'Religion_Mother_id' => 1, 'Address_Mother' => 'تعز - مشرعة وحدنان',
                ]
            );
            $ids[$i + 1] = $p->id;
        }
        return $ids;
    }

    // ============== 5. الطلاب ==============
    private function seedStudents(array $parentIds): array
    {
        $maleNames   = ['يوسف','خالد','إبراهيم','عبدالرحمن','منصر','وليد','أنس','بلال','زيد','أيوب'];
        $femaleNames = ['آية','رقية','هند','دعاء','أسماء','شهد','مريم','رحاب','ندى','جنى'];
        $ids = [];
        for ($i = 1; $i <= self::STUDENT_COUNT; $i++) {
            $isMale = $i <= 10;
            $name = ($isMale ? $maleNames : $femaleNames)[$i - 1 - ($isMale ? 0 : 10)] . ' ' . ['الخباني','الصلوي','الأهدل','المخلافي','الشرعبي'][($i % 5)];
            $s = Student::firstOrCreate(
                ['email' => 'demo_student_' . $i . '@madrasati.app'],
                [
                    'name' => $name, 'password' => Hash::make('12345678'),
                    'gender_id' => $isMale ? 1 : 2, 'nationalitie_id' => 1, 'blood_id' => ($i % 4) + 1,
                    'Date_Birth' => '2014-0' . (($i % 4) + 1) . '-15',
                    'Grade_id' => self::DEMO_GRADE_ID, 'Classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                    'parent_id' => $parentIds[(($i - 1) % 6) + 1], 'academic_year' => self::ACADEMIC_YEAR,
                ]
            );
            $ids[$i] = $s->id;
        }
        return $ids;
    }

    // ============== 6. الدرجات (student_grades) ==============
    private function seedGrades(array $studentIds, array $subjectIds, array $teacherIds): void
    {
        $gradeText = fn($s) => $s >= 90 ? 'ممتاز' : ($s >= 80 ? 'جيد جداً' : ($s >= 70 ? 'جيد' : ($s >= 50 ? 'مقبول' : 'ضعيف')));
        foreach ($studentIds as $s) {
            foreach ($subjectIds as $subKey => $subjId) {
                foreach (['first', 'second'] as $term) {
                    $score = rand(45, 98);
                    StudentGrade::firstOrCreate([
                        'student_id' => $s, 'subject_id' => $subjId, 'term' => $term, 'date' => $term === 'first' ? '2024-12-15' : '2025-05-15',
                    ], [
                        'teacher_id' => $teacherIds[(($subKey - 1) % 3) + 1],
                        'grade_id' => self::DEMO_GRADE_ID, 'classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                        'evaluation_type' => 'score', 'score' => $score, 'grade_text' => $gradeText($score), 'note' => null,
                    ]);
                }
            }
        }
    }

    // ============== 7. الحضور (5 أيام) ==============
    private function seedAttendance(array $studentIds, array $teacherIds): void
    {
        $days = ['2025-11-23','2025-11-24','2025-11-25','2025-11-26','2025-11-27'];
        $tid = $teacherIds[1];
        foreach ($studentIds as $i => $s) {
            foreach ($days as $d) {
                // بعض الطلاب غائبون ≥3 أيام (لتفعيل ميزة 11 absence.daily)
                $present = ($i < 3) ? (in_array($d, ['2025-11-24','2025-11-25','2025-11-26']) ? 0 : 1) : rand(0, 9) > 1 ? 1 : 0;
                Attendance::firstOrCreate([
                    'student_id' => $s, 'attendence_date' => $d,
                ], [
                    'grade_id' => self::DEMO_GRADE_ID, 'classroom_id' => self::DEMO_CLASSROOM_ID,
                    'section_id' => self::DEMO_SECTION_ID, 'teacher_id' => $tid,
                    'attendence_status' => $present,
                ]);
            }
        }
    }

    // ============== 8. استحقاقات الرسوم ==============
    private function seedFees(array $studentIds): void
    {
        $yearly = FeeType::where('code', 'tuition')->first();
        $monthly = FeeType::where('code', 'bus')->first();
        if (!$yearly) { return; }
        foreach ($studentIds as $i => $s) {
            // سنوي: بعضهم دفع جزئياً
            $paid = ($i % 3 === 0) ? 0 : (($i % 3 === 1) ? 60000 : 120000);
            $status = $paid <= 0 ? 'unpaid' : ($paid >= 120000 ? 'paid' : 'partial');
            FeeAssignment::firstOrCreate([
                'fee_type_id' => $yearly->id, 'student_id' => $s, 'academic_year' => self::ACADEMIC_YEAR, 'term' => null, 'month' => null,
            ], [
                'Grade_id' => self::DEMO_GRADE_ID, 'Classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                'amount' => 120000, 'paid_amount' => $paid, 'status' => $status, 'due_date' => '2024-10-01',
            ]);
            // شهري (نوفمبر)
            if ($monthly) {
                FeeAssignment::firstOrCreate([
                    'fee_type_id' => $monthly->id, 'student_id' => $s, 'academic_year' => self::ACADEMIC_YEAR, 'term' => null, 'month' => '2025-11',
                ], [
                    'Grade_id' => self::DEMO_GRADE_ID, 'Classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                    'amount' => 8000, 'paid_amount' => 0, 'status' => 'unpaid', 'due_date' => '2025-11-10',
                ]);
            }
        }
    }

    // ============== 9. المخالفات ==============
    private function seedViolations(array $studentIds): array
    {
        $types = ViolationType::pluck('id', 'severity')->all(); // severity => id
        $defs = [
            [0, 'medium', 'إهمال الواجبات', 'حرمان من الفسحة'],
            [3, 'low', 'التأخر الصباحي', 'تنبيه شفوي'],
            [5, 'high', 'الاعتداء على زميل', 'إيقاف يومين + إخطار ولي الأمر'],
            [7, 'low', 'عدم ارتداء الزي', 'إخطار ولي الأمر'],
            [10, 'medium', 'استخدام الهاتف', 'مصادرة مؤقتة'],
            [12, 'high', 'إهانة معلم', 'إيقاف + لجنة انضباط'],
            [15, 'medium', 'الغياب دون عذر', 'إخطار ولي الأمر'],
            [17, 'low', 'التأخر الصباحي', 'تنبيه شفوي'],
            [18, 'high', 'الاعتداء على زميل', 'إيقاف'],
            [2, 'medium', 'العراك', 'إحالة للمرشد'],
        ];
        $ids = [];
        foreach ($defs as [$idx, $sev, $note, $action]) {
            $sid = $studentIds[($idx % self::STUDENT_COUNT) + 1] ?? $studentIds[1];
            $v = Violation::firstOrCreate([
                'student_id' => $sid, 'occurred_on' => '2025-11-' . str_pad((string)(10 + $idx), 2, '0', STR_PAD_LEFT),
                'violation_type_id' => $types[$sev] ?? 1, 'note' => $note,
            ], [
                'Grade_id' => self::DEMO_GRADE_ID, 'Classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                'severity' => $sev, 'points' => ['low'=>2,'medium'=>4,'high'=>8][$sev],
                'action_taken_ar' => $action, 'reported_by' => null, 'reported_by_type' => 'admin',
                'parent_notified' => $sev === 'high',
            ]);
            $ids[] = $v->id;
        }
        return $ids;
    }

    // ============== 10. جدول الحصص (section 5 × 6 فترات × 5 أيام) ==============
    private function seedTimetable(array $teacherIds, array $subjectIds): void
    {
        $days = ['saturday','sunday','monday','tuesday','wednesday'];
        $periods = Period::orderBy('number')->where('is_break', false)->limit(6)->get();
        if ($periods->isEmpty()) { return; }
        $subjKeys = array_keys($subjectIds);
        foreach ($days as $di => $day) {
            foreach ($periods as $pi => $period) {
                $subKey = $subjKeys[($di + $pi) % count($subjKeys)];
                $tKey = (($subKey - 1) % 3) + 1;
                Timetable::firstOrCreate([
                    'section_id' => self::DEMO_SECTION_ID, 'day' => $day, 'period_id' => $period->id,
                ], [
                    'Grade_id' => self::DEMO_GRADE_ID, 'Classroom_id' => self::DEMO_CLASSROOM_ID,
                    'subject_id' => $subjectIds[$subKey], 'teacher_id' => $teacherIds[$tKey],
                    'room' => 'قاعة ' . chr(64 + $pi + 1), 'double_length' => 1, 'academic_year' => self::ACADEMIC_YEAR,
                ]);
            }
        }
    }

    // ============== 11. الواجبات ==============
    private function seedHomeworks(array $subjectIds, array $teacherIds): void
    {
        $defs = [
            ['واجب القرآن — سورة الكهف', 1, 'file', 'حفظ ومراجعة'],
            ['تمارين الرياضيات — الكسور', 3, 'question', 'حل التمارين 1-5'],
            ['بحث العلوم — دورة الماء', 4, 'file', 'تقرير مختصر'],
        ];
        foreach ($defs as $i => [$title, $subKey, $type, $desc]) {
            $hw = Homework::firstOrCreate([
                'title' => $title, 'subject_id' => $subjectIds[$subKey], 'grade_id' => self::DEMO_GRADE_ID,
            ], [
                'description' => $desc, 'type' => $type, 'due_date' => '2025-12-05', 'score' => 20,
                'classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
                'teacher_id' => $teacherIds[(($subKey - 1) % 3) + 1], 'file_name' => null,
            ]);
            if ($type === 'question') {
                foreach (['ما ناتج 1/2 + 1/4؟' => '3/4', 'بسّط الكسر 4/8' => '1/2', 'ما ناتج 2/3 × 3؟' => '2'] as $q => $a) {
                    HomeworkQuestion::firstOrCreate(['homework_id' => $hw->id, 'title' => $q], [
                        'answers' => $a . ',خيار آخر', 'right_answer' => $a, 'score' => 5,
                    ]);
                }
            }
        }
    }

    // ============== 12. اختبار + أسئلة + درجات ==============
    private function seedQuiz(array $studentIds, array $subjectIds, array $teacherIds): void
    {
        $quiz = Quizze::firstOrCreate([
            'name' => 'اختبار الرياضيات الفصلي', 'subject_id' => $subjectIds[3], 'grade_id' => self::DEMO_GRADE_ID,
        ], [
            'classroom_id' => self::DEMO_CLASSROOM_ID, 'section_id' => self::DEMO_SECTION_ID,
            'teacher_id' => $teacherIds[2], 'exam_type' => 'monthly', 'duration_minutes' => 30,
            'passing_score' => 50, 'max_attempts' => 1, 'shuffle_questions' => false, 'shuffle_options' => true,
            'show_results_immediately' => true, 'anti_cheat' => true,
            'available_from' => '2025-11-20 08:00:00', 'available_to' => '2025-12-20 23:59:00', 'term' => 1,
        ]);
        $qs = [
            ['ما ناتج 7 × 8؟', '54،56،64،58', '56'],
            ['ما ناتج 144 ÷ 12؟', '12،14،11،13', '12'],
            ['العدد الأولي من بين: 4،9،15،7', '4،9،15،7', '7'],
            ['ما ناتج 15²؟', '215،225،250،205', '225'],
            ['ما ناتج 3/4 + 1/4؟', '1،3/4،1/2،4/4', '1'],
        ];
        $qIds = [];
        foreach ($qs as $i => [$title, $answers, $right]) {
            $q = Question::firstOrCreate([
                'title' => $title, 'quizze_id' => $quiz->id,
            ], [
                'question_type' => 'mcq', 'answers' => $answers, 'right_answer' => $right,
                'options_json' => null, 'correct_answers_json' => null, 'explanation' => null,
                'media_path' => null, 'media_type' => 'none', 'difficulty' => ['easy','medium','medium','hard','easy'][$i],
                'score' => 4,
            ]);
            $qIds[] = $q->id;
        }
        // درجات لـ10 طلاب
        foreach (array_slice($studentIds, 0, 10, true) as $i => $sid) {
            Degree::firstOrCreate([
                'quizze_id' => $quiz->id, 'student_id' => $sid, 'question_id' => $qIds[$i % 5],
            ], ['score' => rand(2, 4), 'abuse' => 0, 'date' => '2025-11-25', 'note' => null]);
        }
    }

    // ============== 13. قيم الحقول المخصصة ==============
    private function seedCustomFieldValues(array $studentIds): void
    {
        $fields = CustomField::where('applies_to', 'student')->get();
        if ($fields->isEmpty()) { return; }
        foreach ($studentIds as $i => $sid) {
            foreach ($fields as $f) {
                $val = match ($f->key) {
                    'national_id'   => '0' . str_pad((string)(500000 + $i), 10, '0'),
                    'birth_place'   => 'تعز',
                    'blood_type'    => ['O+','A+','B+','AB+'][$i % 4],
                    'enroll_date'   => '2024-09-01',
                    'health_notes'  => $i % 5 === 0 ? 'حساسية من الفول السوداني' : null,
                    default         => null,
                };
                if ($val !== null) {
                    CustomFieldValue::firstOrCreate([
                        'custom_field_id' => $f->id, 'model_type' => Student::class, 'model_id' => $sid,
                    ], ['value' => $val]);
                }
            }
        }
    }

    // ============== 14. السنوات الدراسية ==============
    private function seedAcademicYears(): void
    {
        $cur = AcademicYear::firstOrCreate(['name' => self::ACADEMIC_YEAR], ['start_date' => '2024-09-01', 'end_date' => '2025-06-30', 'is_current' => true]);
        AcademicYear::firstOrCreate(['name' => '2025/2026'], ['start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => false]);
    }

    // ============== 15. إشعارات للمدير ==============
    private function seedNotifications(): void
    {
        $admin = DB::table('users')->where('email', 'admin@madrasati.app')->first();
        if (!$admin) { return; }
        $rows = [
            ['title' => 'تجربة: رسوم متأخرة', 'body' => 'لديك 7 طلاب برسوم غير مدفوعة في الشعبة 5.', 'type' => 'fee'],
            ['title' => 'تجربة: مخالفة عالية', 'body' => 'سُجِّلت مخالفة عالية الخطورة لطالب.', 'type' => 'violation'],
            ['title' => 'تجربة: تقرير أسبوعي', 'body' => 'التقرير الأسبوعي جاهز.', 'type' => 'job'],
        ];
        foreach ($rows as $r) {
            DB::table('notifications')->updateOrInsert(
                ['type' => 'App\\Notifications\\DemoNotification', 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $admin->id, 'data' => json_encode($r, JSON_UNESCAPED_UNICODE)],
                ['read_at' => null, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
