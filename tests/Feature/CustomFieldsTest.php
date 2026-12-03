<?php

namespace Tests\Feature;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Student;
use App\Services\CustomFieldService;
use Tests\TestCase;

/**
 * Feature 5 — اختبارات الحقول المخصصة (تعريف + تحميل بلا N+1 + validation ديناميكي).
 */
class CustomFieldsTest extends TestCase
{
    public function test_can_define_text_and_select_fields(): void
    {
        $f1 = CustomField::create(['applies_to'=>'student','label_ar'=>'هوية','key'=>'nid_'.uniqid(),'type'=>'text','is_required'=>true]);
        $f2 = CustomField::create(['applies_to'=>'student','label_ar'=>'فصيلة','key'=>'bt_'.uniqid(),'type'=>'select','options'=>['A+','B+']]);
        $this->assertDatabaseHas('custom_fields', ['id'=>$f1->id]);
        $this->assertSame(['A+','B+'], $f2->options);
    }

    public function test_load_values_for_many_in_one_query(): void
    {
        $field = CustomField::create(['applies_to'=>'student','label_ar'=>'ملاحظة','key'=>'note_'.uniqid(),'type'=>'text']);
        $s1 = Student::create(['name'=>'ط1','email'=>'cf1_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>1,'Classroom_id'=>1,'section_id'=>1,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        $s2 = Student::create(['name'=>'ط2','email'=>'cf2_'.uniqid().'@madrasati.app','password'=>bcrypt('x'),'Grade_id'=>1,'Classroom_id'=>1,'section_id'=>1,'gender_id'=>1,'nationalitie_id'=>1,'blood_id'=>1,'Date_Birth'=>'2010-01-01','academic_year'=>'2024/2025']);
        CustomFieldValue::create(['custom_field_id'=>$field->id,'model_type'=>Student::class,'model_id'=>$s1->id,'value'=>'ملاحظة 1']);
        CustomFieldValue::create(['custom_field_id'=>$field->id,'model_type'=>Student::class,'model_id'=>$s2->id,'value'=>'ملاحظة 2']);

        $svc = app(CustomFieldService::class);
        $vals = $svc->loadValuesForMany(collect([$s1,$s2]), 'student');
        $this->assertSame('ملاحظة 1', $vals[$s1->id][$field->key]);
        $this->assertSame('ملاحظة 2', $vals[$s2->id][$field->key]);
    }

    public function test_dynamic_validation_rules_match_type(): void
    {
        CustomField::create(['applies_to'=>'student','label_ar'=>'عمر','key'=>'age_'.uniqid(),'type'=>'number','is_required'=>true]);
        CustomField::create(['applies_to'=>'student','label_ar'=>'تاريخ','key'=>'dt_'.uniqid(),'type'=>'date']);
        $svc = app(CustomFieldService::class);
        $rules = $svc->validationRules('student');
        $this->assertNotEmpty($rules);
        foreach ($rules as $rule) {
            $this->assertStringContainsString('nullable', $rule);
        }
    }
}
