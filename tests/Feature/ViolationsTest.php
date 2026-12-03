<?php

namespace Tests\Feature;

use App\Models\My_Parent;
use App\Models\Student;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Notifications\ParentViolationNotification;
use App\Services\ViolationService;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Feature 2 — اختبارات الانضباط والسلوك.
 * تغطّي: تسجيل المخالفة + الإشعار التلقائي عند high + لوحة أكثر الطلاب.
 */
class ViolationsTest extends TestCase
{
    private function makeStudent(): Student
    {
        return Student::create([
            'name' => 'طالب مخالفة', 'email' => 'viol_' . uniqid() . '@madrasati.app',
            'password' => bcrypt('12345678'),
            'Grade_id' => 1, 'Classroom_id' => 1, 'section_id' => 1,
            'gender_id' => 1, 'nationalitie_id' => 1, 'blood_id' => 1,
            'Date_Birth' => '2010-01-01', 'academic_year' => '2024/2025',
        ]);
    }

    public function test_violation_type_can_be_created(): void
    {
        $t = ViolationType::create(['name_ar' => 'مخالفة اختبار', 'severity' => 'medium', 'default_points' => 3]);
        $this->assertDatabaseHas('violation_types', ['id' => $t->id, 'name_ar' => 'مخالفة اختبار']);
    }

    public function test_recording_high_severity_notifies_parent(): void
    {
        Notification::fake();
        $type = ViolationType::create(['name_ar' => 'اعتداء', 'severity' => 'high', 'default_points' => 8]);
        $student = $this->makeStudent();
        $parent = My_Parent::create([
            'Email' => 'p_' . uniqid() . '@madrasati.app', 'Password' => bcrypt('12345678'),
            'Name_Father' => 'أب', 'Phone_Father' => '0500000000', 'National_ID_Father' => '000',
            'Job_Father' => 'موظف', 'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => 1,
            'Address_Father' => 'صنعاء', 'Religion_Father_id' => 1,
        ]);
        $student->update(['parent_id' => $parent->id]);

        $svc = app(ViolationService::class);
        $v = $svc->record([
            'violation_type_id' => $type->id, 'student_id' => $student->id,
            'occurred_on' => '2026-11-25',
        ]);

        $this->assertEquals('high', $v->severity);
        $this->assertTrue((bool) $v->parent_notified, 'parent should be marked notified on high severity');
        Notification::assertSentTo($parent, ParentViolationNotification::class);
    }

    public function test_top_violators_aggregates_points(): void
    {
        $type = ViolationType::create(['name_ar' => 'غياب', 'severity' => 'medium', 'default_points' => 3]);
        $s = $this->makeStudent();
        $svc = app(ViolationService::class);
        $svc->record(['violation_type_id' => $type->id, 'student_id' => $s->id, 'occurred_on' => now()]);
        $svc->record(['violation_type_id' => $type->id, 'student_id' => $s->id, 'occurred_on' => now()]);

        $top = $svc->topViolators(10, now()->format('Y-m'));
        $found = collect($top)->firstWhere('student_id', $s->id);
        $this->assertNotNull($found);
        $this->assertSame(6, $found['total'], '2 violations x 3 points');
        $this->assertSame(2, $found['count']);
    }
}
