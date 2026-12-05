<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\FeeAssignment;
use App\Models\FeeType;
use App\Models\My_Parent;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Violation;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * MultiSchoolDemoSeeder — يُنشئ بيئة متعدّدة المدارس للمعاينة.
 *
 * الناتج:
 *  - مستخدم super_admin: super@madrasati.app / 12345678 (يدير كل المدارس + مبدّل المدارس)
 *  - 3 مدارس منفصلة، لكلٍّ:
 *      • tenant (اسم/شعار/نطاق فرعي/خطة)
 *      • حساب مدير خاص (role=admin, tenant_id)
 *      • هيكل أكاديمي خاص (مرحلة/صف/شعبة/مواد/معلمون/أولياء/طلاب)
 *      • درجات + حضور + رسوم + مخالفات — كلها معزولة بـ tenant_id
 *
 * التشغيل: php artisan db:seed --class=MultiSchoolDemoSeeder
 * ملاحظة: يستبدل DemoDataSeeder الغني للشعبة 5؛ يُفضّل تشغيل DemoDataSeeder قبله
 * لملء المدرسة الافتراضية بالكامل، ثم هذا لإضافة مدرستين منفصلتين.
 */
class MultiSchoolDemoSeeder extends Seeder
{
    public function run(): void
    {
        try { DB::statement(DB::getDriverName() === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=0;' : "SET session_replication_role = 'replica'"); } catch (\Throwable $e) { /* Neon: permission denied for session_replication_role — proceed without FK disabling */ };

        // ضمان البنية المرجعية العامة + fee/violation types + tenant افتراضي
        $this->ensureGlobals();

        // super_admin
        User::firstOrCreate(
            ['email' => 'super@madrasati.app'],
            ['name' => 'المدير العام', 'password' => Hash::make('12345678'), 'role' => 'super_admin', 'tenant_id' => 1]
        );

        // المدرستان الإضافيتان (المدرسة الافتراضية id=1 يملؤها DemoDataSeeder)
        $schools = [
            ['name' => 'مدرسة النور النموذجية', 'slug' => 'alnoor', 'color' => '#1d4ed8', 'plan' => 'pro'],
            ['name' => 'مدرسة الأمل الحديثة',   'slug' => 'alamal', 'color' => '#0f766e', 'plan' => 'free'],
        ];

        foreach ($schools as $cfg) {
            $tenant = Tenant::firstOrCreate(
                ['slug' => $cfg['slug']],
                [
                    'name' => $cfg['name'], 'email' => $cfg['slug'] . '@madrasati.app',
                    'phone' => '07' . rand(7000000, 7999999), 'address' => 'تعز',
                    'plan' => $cfg['plan'], 'is_active' => true,
                    'settings' => ['tagline' => $cfg['name'] . ' — منصة مور', 'primary_color' => $cfg['color']],
                ]
            );
            // مدير المدرسة
            User::firstOrCreate(
                ['email' => 'admin@' . $cfg['slug'] . '.madrasati.app'],
                ['name' => 'مدير ' . $cfg['name'], 'password' => Hash::make('12345678'), 'role' => 'admin', 'tenant_id' => $tenant->id]
            );
            $this->seedSchoolData($tenant->id, $cfg['slug']);
        }

        try { DB::statement(DB::getDriverName() === 'mysql' ? 'SET FOREIGN_KEY_CHECKS=1;' : "SET session_replication_role = 'origin'"); } catch (\Throwable $e) { /* ignored */ };
        $this->command->info('MultiSchoolDemoSeeder: تم إنشاء 3 مدارس منفصلة.');
        $this->command->info('super_admin: super@madrasati.app / 12345678 (مع مبدّل المدارس في الأعلى)');
        $this->command->info('مدير النور: admin@alnoor.madrasati.app | مدير الأمل: admin@alamal.madrasati.app / 12345678');
    }

    private function ensureGlobals(): void
    {
        // مرجع عام مشترك بين المدارس
        DB::table('genders')->updateOrInsert(['id' => 1], ['Name' => 'ذكر', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('genders')->updateOrInsert(['id' => 2], ['Name' => 'أنثى', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('nationalities')->updateOrInsert(['id' => 1], ['Name' => json_encode(['ar' => 'يمني', 'en' => 'Yemeni'], JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
        foreach (['O+','A+','B+','AB+','O-','A-','B-','AB-'] as $i => $b) {
            DB::table('type__bloods')->updateOrInsert(['id' => $i + 1], ['Name' => $b, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('religions')->updateOrInsert(['id' => 1], ['Name' => 'مسلم', 'created_at' => now(), 'updated_at' => now()]);
        foreach (['اللغة العربية','الرياضيات','العلوم','اللغة الإنجليزية','التربية الإسلامية','الاجتماعيات'] as $i => $s) {
            DB::table('specializations')->updateOrInsert(['id' => $i + 1], ['Name' => $s, 'created_at' => now(), 'updated_at' => now()]);
        }
        // tenant افتراضي
        DB::table('tenants')->updateOrInsert(['id' => 1], ['name' => 'المدرسة الافتراضية', 'slug' => 'default', 'email' => 'default@madrasati.app', 'plan' => 'free', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        // fee/violation types
        foreach ([FeeTypeSeeder::class, ViolationTypeSeeder::class] as $cls) { with(new $cls)->run(); }
    }

    /** بيانات معزولة لمدرسة واحدة (tenant). */
    private function seedSchoolData(int $tenantId, string $slug): void
    {
        \App\Traits\BelongsToTenant::forceTenant($tenantId);

        // هيكل أكاديمي خاص بالمدرسة
        $grade = \App\Models\Grade::firstOrCreate(
            ['tenant_id' => $tenantId, 'Name' => json_encode(['ar' => 'المرحلة الأساسية', 'en' => 'Basic'], JSON_UNESCAPED_UNICODE)],
            ['Notes' => '']
        );
        $classroom = \App\Models\Classroom::firstOrCreate(
            ['tenant_id' => $tenantId, 'Name_Class' => json_encode(['ar' => 'السادس', 'en' => 'Sixth'], JSON_UNESCAPED_UNICODE), 'Grade_id' => $grade->id]
        );
        $section = Section::firstOrCreate(
            ['tenant_id' => $tenantId, 'Name_Section' => json_encode(['ar' => 'أ', 'en' => 'A'], JSON_UNESCAPED_UNICODE), 'Grade_id' => $grade->id, 'Class_id' => $classroom->id],
            ['Status' => 1]
        );

        // معلمون
        $teachers = [];
        foreach ([['أحمد','ذكر',1],['فاطمة','أنثى',2]] as $i => [$nm, $g, $spec]) {
            $teachers[] = Teacher::firstOrCreate(
                ['email' => "{$slug}_teacher_" . ($i+1) . "@madrasati.app"],
                ['name' => $nm, 'password' => Hash::make('12345678'), 'Specialization_id' => $spec, 'Gender_id' => $g === 'ذكر' ? 1 : 2, 'Joining_Date' => '2021-09-01', 'Address' => 'تعز']
            )->id;
        }

        // مواد
        $subjects = [];
        foreach (['القرآن الكريم','اللغة العربية','الرياضيات','العلوم'] as $i => $sn) {
            $subjects[] = Subject::firstOrCreate(
                ['name' => json_encode(['ar' => $sn, 'en' => $sn], JSON_UNESCAPED_UNICODE), 'grade_id' => $grade->id, 'classroom_id' => $classroom->id],
                ['term' => 1, 'teacher_id' => $teachers[$i % 2]]
            )->id;
        }

        // أولياء + طلاب
        $parentIds = [];
        for ($p = 1; $p <= 3; $p++) {
            $parentIds[] = My_Parent::firstOrCreate(
                ['email' => "{$slug}_parent_{$p}@madrasati.app"],
                $this->parentAttrs($p)
            )->id;
        }
        $studentIds = [];
        $names = ['محمد','آية','خالد','رقية','إبراهيم','هند'];
        for ($i = 1; $i <= 6; $i++) {
            $studentIds[] = Student::firstOrCreate(
                ['email' => "{$slug}_student_{$i}@madrasati.app"],
                [
                    'name' => $names[$i-1] . ' ' . ucfirst($slug), 'password' => Hash::make('12345678'),
                    'gender_id' => ($i % 2) + 1, 'nationalitie_id' => 1, 'blood_id' => ($i % 4) + 1,
                    'Date_Birth' => '2013-05-0' . ($i % 9 + 1), 'Grade_id' => $grade->id,
                    'Classroom_id' => $classroom->id, 'section_id' => $section->id,
                    'parent_id' => $parentIds[($i-1) % 3], 'academic_year' => '2024/2025',
                ]
            )->id;
        }

        // درجات + حضور + رسوم + مخالفات
        $gt = function($s){ return $s>=90?'ممتاز':($s>=80?'جيد جداً':($s>=70?'جيد':($s>=50?'مقبول':'ضعيف'))); };
        foreach ($studentIds as $sid) {
            foreach ($subjects as $subjId) {
                $score = rand(50, 98);
                StudentGrade::firstOrCreate(
                    ['student_id' => $sid, 'subject_id' => $subjId, 'term' => 'first', 'date' => '2024-12-15'],
                    ['teacher_id' => $teachers[0], 'grade_id' => $grade->id, 'classroom_id' => $classroom->id, 'section_id' => $section->id, 'evaluation_type' => 'score', 'score' => $score, 'grade_text' => $gt($score)]
                );
            }
            Attendance::firstOrCreate(
                ['student_id' => $sid, 'attendence_date' => '2025-11-25'],
                ['grade_id' => $grade->id, 'classroom_id' => $classroom->id, 'section_id' => $section->id, 'teacher_id' => $teachers[0], 'attendence_status' => rand(0,9) > 1 ? 1 : 0]
            );
        }

        $fee = FeeType::first();
        if ($fee) {
            foreach ($studentIds as $i => $sid) {
                $paid = ($i % 3 === 0) ? 0 : 60000;
                FeeAssignment::firstOrCreate(
                    ['fee_type_id' => $fee->id, 'student_id' => $sid, 'academic_year' => '2024/2025'],
                    ['Grade_id' => $grade->id, 'Classroom_id' => $classroom->id, 'section_id' => $section->id, 'amount' => 120000, 'paid_amount' => $paid, 'status' => $paid>=120000?'paid':($paid>0?'partial':'unpaid'), 'due_date' => '2024-10-01']
                );
            }
        }

        $vtype = ViolationType::first();
        if ($vtype) {
            foreach (array_slice($studentIds, 0, 3) as $i => $sid) {
                Violation::firstOrCreate(
                    ['student_id' => $sid, 'occurred_on' => '2025-11-' . str_pad((string)(10+$i),2,'0',STR_PAD_LEFT), 'violation_type_id' => $vtype->id],
                    ['Grade_id' => $grade->id, 'Classroom_id' => $classroom->id, 'section_id' => $section->id, 'severity' => ['low','medium','high'][$i % 3], 'points' => [2,4,8][$i % 3], 'note' => 'مخالفة تجريبية', 'reported_by_type' => 'admin', 'parent_notified' => false]
                );
            }
        }

        AcademicYear::firstOrCreate(['name' => '2024/2025'], ['start_date' => '2024-09-01', 'end_date' => '2025-06-30', 'is_current' => true]);
        foreach (['grades','classrooms','sections'] as $t) {
            DB::table($t)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
        }

        \App\Traits\BelongsToTenant::forceTenant(null);
        $this->command->info("  ✓ مدرسة [{$slug}] (tenant {$tenantId}): 6 طلاب + 4 مواد + درجات/حضور/رسوم/مخالفات");
    }

    private function parentAttrs(int $i): array
    {
        return [
            'password' => Hash::make('12345678'),
            'Name_Father' => 'ولي أمر ' . $i, 'National_ID_Father' => str_pad((string)(1000+$i),10,'0'),
            'Passport_ID_Father' => 'P' . (2000+$i), 'Phone_Father' => '07' . str_pad((string)(700000+$i),8,'0'),
            'Job_Father' => 'موظف', 'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => ($i%4)+1, 'Religion_Father_id' => 1, 'Address_Father' => 'تعز',
            'Name_Mother' => 'أم ' . $i, 'National_ID_Mother' => str_pad((string)(3000+$i),10,'0'),
            'Passport_ID_Mother' => 'PM' . (4000+$i), 'Phone_Mother' => '07' . str_pad((string)(800000+$i),8,'0'),
            'Job_Mother' => 'ربة منزل', 'Nationality_Mother_id' => 1, 'Blood_Type_Mother_id' => (($i+2)%4)+1, 'Religion_Mother_id' => 1, 'Address_Mother' => 'تعز',
        ];
    }
}
