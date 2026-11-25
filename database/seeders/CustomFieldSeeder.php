<?php

namespace Database\Seeders;

use App\Models\CustomField;
use Illuminate\Database\Seeder;

/**
 * Feature 5 — حقول مخصصة افتراضية للطالب (بيئة يمنية).
 */
class CustomFieldSeeder extends Seeder
{
    public function run(): void
    {
        $fields = [
            ['applies_to'=>'student','label_ar'=>'رقم الهوية','key'=>'national_id','type'=>'text','is_required'=>false,'sort_order'=>1],
            ['applies_to'=>'student','label_ar'=>'محل الميلاد','key'=>'birth_place','type'=>'text','is_required'=>false,'sort_order'=>2],
            ['applies_to'=>'student','label_ar'=>'الدم','key'=>'blood_type','type'=>'select','options'=>['O+','A+','B+','AB+','O-','A-','B-','AB-'],'sort_order'=>3],
            ['applies_to'=>'student','label_ar'=>'تاريخ التسجيل','key'=>'enroll_date','type'=>'date','sort_order'=>4],
            ['applies_to'=>'student','label_ar'=>'ملاحظات صحية','key'=>'health_notes','type'=>'text','sort_order'=>5],
        ];
        foreach ($fields as $f) {
            CustomField::firstOrCreate(['applies_to'=>$f['applies_to'],'key'=>$f['key']], $f);
        }
    }
}
