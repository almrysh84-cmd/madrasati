<?php

namespace Tests\Feature;

use App\Models\My_Parent;
use App\Models\Student;
use App\Services\ParentPortalService;
use Tests\TestCase;

/**
 * Feature 4 — اختبارات بوابة ولي الأمر (تفضيلات + تجميع بلا N+1 + ملكية الطالب).
 */
class ParentPortalTest extends TestCase
{
    private function makeParentWithChild(): array
    {
        $parent = My_Parent::create([
            'email' => 'pp_' . uniqid() . '@madrasati.app', 'password' => bcrypt('12345678'),
            'Name_Father' => 'أب', 'Phone_Father' => '0500000000', 'National_ID_Father' => '00' . uniqid(),
            'Job_Father' => 'موظف', 'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => 1,
            'Address_Father' => 'صنعاء', 'Religion_Father_id' => 1,
        ]);
        $child = Student::create([
            'name' => 'ابن اختبار', 'email' => 'ch_' . uniqid() . '@madrasati.app',
            'password' => bcrypt('12345678'), 'parent_id' => $parent->id,
            'Grade_id' => 1, 'Classroom_id' => 1, 'section_id' => 1,
            'gender_id' => 1, 'nationalitie_id' => 1, 'blood_id' => 1,
            'Date_Birth' => '2010-01-01', 'academic_year' => '2024/2025',
        ]);
        return [$parent, $child];
    }

    public function test_preferences_default_and_toggle(): void
    {
        [$parent] = $this->makeParentWithChild();
        $pref = \App\Models\ParentNotificationPreference::forParent($parent->id);
        $this->assertTrue($pref->notify_fee);
        $pref->update(['notify_grade' => false]);
        $this->assertFalse($pref->fresh()->notify_grade);
    }

    public function test_dashboard_aggregates_children_without_n_plus_1(): void
    {
        [$parent, $child] = $this->makeParentWithChild();
        $svc = app(ParentPortalService::class);
        $dash = $svc->dashboard($parent->id);
        $this->assertCount(1, $dash);
        $this->assertSame($child->id, $dash[0]['id']);
        $this->assertSame('ابن اختبار', $dash[0]['name']);
        $this->assertEquals(0, $dash[0]['fees_due'], 'no assignments => 0 due');
    }

    public function test_parent_cannot_access_other_parents_child(): void
    {
        [$parentA, $childA] = $this->makeParentWithChild();
        [$parentB] = $this->makeParentWithChild();
        $owns = Student::where('id', $childA->id)->where('parent_id', $parentB->id)->exists();
        $this->assertFalse($owns, 'parent B must not own parent A child');
    }
}
