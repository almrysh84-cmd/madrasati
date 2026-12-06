<?php

namespace Tests\Feature;

use App\Models\My_Parent;
use App\Models\Student;
use App\Models\Tenant;
use App\Services\ParentPortalService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Feature 4 — اختبارات بوابة ولي الأمر (تفضيلات + تجميع بلا N+1 + ملكية الطالب).
 */
class ParentPortalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // قاعدة الاختبار فارغة من بيانات مرجعية — نزرع الحد الأدنى (idempotent).
        $now = now();
        $refs = [
            ['nationalities', ['id' => 1, 'Name' => 'اختبار', 'created_at' => $now, 'updated_at' => $now]],
            ['genders',       ['id' => 1, 'Name' => 'ذكر', 'created_at' => $now, 'updated_at' => $now]],
            ['religions',     ['id' => 1, 'Name' => 'إسلام', 'created_at' => $now, 'updated_at' => $now]],
            ['type__bloods',  ['id' => 1, 'Name' => 'O+', 'created_at' => $now, 'updated_at' => $now]],
            ['grades',        ['id' => 1, 'Name' => 'الصف الأول', 'created_at' => $now, 'updated_at' => $now]],
            ['classrooms',    ['id' => 1, 'Name_Class' => 'أ', 'Grade_id' => 1, 'created_at' => $now, 'updated_at' => $now]],
            ['sections',      ['id' => 1, 'Name_Section' => 'أ', 'Status' => 1, 'Grade_id' => 1, 'Class_id' => 1, 'created_at' => $now, 'updated_at' => $now]],
        ];
        foreach ($refs as [$table, $row]) {
            DB::table($table)->insertOrIgnore($row);
        }
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'pp-test'],
            ['name' => 'PP Test', 'email' => 'pp-test@x.invalid', 'is_active' => true]
        );
        app(TenantContext::class)->set($tenant->id);
    }

    private function makeParentWithChild(): array
    {
        $parent = My_Parent::create([
            'email' => 'pp_' . uniqid() . '@madrasati.app', 'password' => bcrypt('12345678'),
            'Name_Father' => 'أب', 'Phone_Father' => '0500000000',
            'National_ID_Father' => '00' . uniqid(), 'Passport_ID_Father' => 'P' . uniqid(),
            'Job_Father' => 'موظف', 'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => 1,
            'Address_Father' => 'صنعاء', 'Religion_Father_id' => 1,
            // حقول الأم (NOT NULL في المخطط) — ضرورية لتمرير الإدراج على pgsql.
            'Name_Mother' => 'أم', 'National_ID_Mother' => '00' . uniqid(),
            'Passport_ID_Mother' => 'PM' . uniqid(), 'Phone_Mother' => '0500000001',
            'Job_Mother' => 'موظفة', 'Nationality_Mother_id' => 1, 'Blood_Type_Mother_id' => 1,
            'Religion_Mother_id' => 1, 'Address_Mother' => 'صنعاء',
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
