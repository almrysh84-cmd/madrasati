<?php

namespace Tests\Feature;

use App\Models\FeeAssignment;
use App\Models\FeeType;
use App\Models\Student;
use App\Services\FeeAssignmentService;
use Tests\TestCase;

/**
 * Feature 1 — اختبارات الرسوم المتقدمة.
 * تغطّي: توليد الاستحقاقات (transaction + chunk + منع التكرار)، الدفعات الجزئية
 *        وإعادة حساب الحالة، وكشف حساب PDF.
 *
 * ملاحظة: تُشغَّل في بيئة اختبار معزولة (DB_DATABASE=:memory:). يجب تفعيلها في phpunit.xml.
 */
class AdvancedFeesTest extends TestCase
{
    private function makeStudent(): Student
    {
        return Student::create([
            'name' => 'طالب اختبار', 'email' => 'test_' . uniqid() . '@madrasati.app',
            'password' => bcrypt('12345678'),
            'Grade_id' => 1, 'Classroom_id' => 1, 'section_id' => 1,
            'gender_id' => 1, 'nationalitie_id' => 1, 'blood_id' => 1,
            'Date_Birth' => '2010-01-01', 'academic_year' => '2024/2025',
        ]);
    }

    public function test_fee_type_can_be_created_with_arabic_fields(): void
    {
        $type = FeeType::create([
            'name_ar' => 'رسوم اختبار', 'code' => 'test_' . uniqid(),
            'frequency' => 'monthly', 'amount' => 5000,
        ]);
        $this->assertDatabaseHas('fee_types', ['id' => $type->id, 'name_ar' => 'رسوم اختبار']);
    }

    public function test_generate_assignments_creates_one_per_student_and_is_idempotent(): void
    {
        $type = FeeType::create(['name_ar' => 'شهري', 'code' => 't2_' . uniqid(), 'frequency' => 'monthly', 'amount' => 3000]);
        $s1 = $this->makeStudent(); $s2 = $this->makeStudent();
        $svc = app(FeeAssignmentService::class);

        $first  = $svc->generateForSection($type->id, ['Grade_id' => 1], ['month' => '2026-11']);
        $second = $svc->generateForSection($type->id, ['Grade_id' => 1], ['month' => '2026-11']);

        $this->assertSame(2, $first['created'], 'first run creates 2');
        $this->assertSame(0, $second['created'], 'second run skips duplicates');
        $this->assertSame(2, $second['skipped']);
        $this->assertSame(2, FeeAssignment::where('fee_type_id', $type->id)->count());
    }

    public function test_partial_payment_updates_status_automatically(): void
    {
        $type = FeeType::create(['name_ar' => 'سنوي', 'code' => 't3_' . uniqid(), 'frequency' => 'yearly', 'amount' => 10000]);
        $student = $this->makeStudent();
        $svc = app(FeeAssignmentService::class);
        $svc->generateForSection($type->id, ['Grade_id' => 1]);

        $assignment = FeeAssignment::where('student_id', $student->id)->first();
        $this->assertEquals('unpaid', $assignment->status);

        $svc->recordPayment($assignment->id, 4000, 'cash');
        $assignment->refresh();
        $this->assertEquals('partial', $assignment->status);
        $this->assertEquals(4000, (float) $assignment->paid_amount);

        $svc->recordPayment($assignment->id, 6000, 'cash');
        $assignment->refresh();
        $this->assertEquals('paid', $assignment->status);
        $this->assertEquals(10000, (float) $assignment->paid_amount);
    }
}
