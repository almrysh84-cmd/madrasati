<?php

namespace Tests\Database;

use App\Models\Grade;
use App\Models\Classroom;
use App\Models\Section;
use App\Models\My_Parent;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * يُجهّز بيانات مرجعية صغيرة للاختبارات: جداول مرجعية (genders/nationalities/...)
 * + صف/مرحلة/قسم + ولي أمر صالح ضمن سياق المدرسة الحالية، حتى يمكن إنشاء
 * طالب صحيح دون انتهاك قيود NOT NULL / FK.
 */
trait SeedsReferenceData
{
    protected function seedReference(int $tenantId): array
    {
        app(TenantContext::class)->set($tenantId);

        // جداول مرجعية (بلا tenant_id) — إدراج إن لم توجد
        $ensure = [
            'genders'        => ['id' => 1, 'Name' => 'ذكر', 'created_at' => now(), 'updated_at' => now()],
            'nationalities'  => ['id' => 1, 'Name' => 'سعودي', 'created_at' => now(), 'updated_at' => now()],
            'type__bloods'   => ['id' => 1, 'Name' => 'O+', 'created_at' => now(), 'updated_at' => now()],
            'religions'      => ['id' => 1, 'Name' => 'الإسلام', 'created_at' => now(), 'updated_at' => now()],
            'specializations'=> ['id' => 1, 'Name' => 'عام', 'created_at' => now(), 'updated_at' => now()],
        ];
        foreach ($ensure as $t => $row) {
            if (!DB::table($t)->where('id', 1)->exists()) {
                DB::table($t)->insert($row);
            }
        }

        // أسماء فريدة لكل tenant (grades.Name له قيد UNIQUE عالمي — عيب schema سابق).
        $grade = Grade::firstOrCreate(
            ['tenant_id' => $tenantId],
            ['Name' => ['ar' => 'مرحلة ' . $tenantId, 'en' => 'Grade ' . $tenantId], 'Notes' => 'test']
        );
        $classroom = Classroom::firstOrCreate(
            ['tenant_id' => $tenantId, 'Name_Class' => '1-A-' . $tenantId, 'Grade_id' => $grade->id],
        );
        // Status عمود NOT NULL غير موجود في fillable → نضبطه مباشرة.
        $section = Section::firstOrNew(
            ['tenant_id' => $tenantId, 'Name_Section' => '1-' . $tenantId, 'Grade_id' => $grade->id, 'Class_id' => $classroom->id],
        );
        if (!$section->exists) {
            $section->Status = 1;
            $section->save();
        }

        $parent = My_Parent::create([
            'email' => uniqid('p', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'Name_Father' => ['ar' => 'الأب', 'en' => 'Father'],
            'National_ID_Father' => '1000000001',
            'Passport_ID_Father' => 'P1000000001',
            'Phone_Father' => '0500000001',
            'Job_Father' => ['ar' => 'مهندس', 'en' => 'Engineer'],
            'Nationality_Father_id' => 1,
            'Blood_Type_Father_id' => 1,
            'Religion_Father_id' => 1,
            'Address_Father' => 'الرياض',
            'Name_Mother' => ['ar' => 'الأم', 'en' => 'Mother'],
            'National_ID_Mother' => '2000000001',
            'Passport_ID_Mother' => 'P2000000001',
            'Phone_Mother' => '0500000002',
            'Job_Mother' => ['ar' => 'معلمة', 'en' => 'Teacher'],
            'Nationality_Mother_id' => 1,
            'Blood_Type_Mother_id' => 1,
            'Religion_Mother_id' => 1,
            'Address_Mother' => 'الرياض',
        ]);

        return [
            'grade' => $grade, 'classroom' => $classroom,
            'section' => $section, 'parent' => $parent,
            'gender_id' => 1, 'nationalitie_id' => 1, 'blood_id' => 1,
        ];
    }
}
