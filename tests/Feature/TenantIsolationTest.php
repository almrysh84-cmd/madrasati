<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\Student;
use App\Models\My_Parent;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Database\SeedsReferenceData;
use Tests\TestCase;

/**
 * اختبارات عزل المدارس (قاعدة 6) — سيناريوهات 1، 2، 3، 9.
 * قاعدة اختبار منفصلة (DB_DATABASE=madrasati_test على Neon). لا تلمس الإنتاج.
 */
class TenantIsolationTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsReferenceData;

    private Tenant $schoolA;
    private Tenant $schoolB;
    private array $refA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schoolA = Tenant::create(['name' => 'Alnoor', 'slug' => 'alnoor', 'email' => 'a@x.invalid', 'is_active' => true]);
        $this->schoolB = Tenant::create(['name' => 'AlFajr', 'slug' => 'alfajr', 'email' => 'b@x.invalid', 'is_active' => true]);
        $this->refA = $this->seedReference($this->schoolA->id);
    }

    private function useTenant(?int $id): void
    {
        app(TenantContext::class)->set($id);
    }

    private function makeStudent(array $ref): Student
    {
        return Student::create([
            'name' => ['ar' => 'طالب', 'en' => 'Student'],
            'email' => uniqid('stu', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'gender_id' => $ref['gender_id'],
            'nationalitie_id' => $ref['nationalitie_id'],
            'blood_id' => $ref['blood_id'],
            'Date_Birth' => '2010-01-01',
            'Grade_id' => $ref['grade']->id,
            'Classroom_id' => $ref['classroom']->id,
            'section_id' => $ref['section']->id,
            'parent_id' => $ref['parent']->id,
            'academic_year' => '2026',
        ]);
    }

    /** سيناريو 1: سياق المدرسة A لا يرى طلاب B ولا بالـID المباشر. */
    public function test_school_a_cannot_see_school_b_students()
    {
        $this->useTenant($this->schoolA->id);
        $stuA = $this->makeStudent($this->refA);

        $this->useTenant($this->schoolB->id);
        $refB = $this->seedReference($this->schoolB->id);
        $stuB = $this->makeStudent($refB);

        $this->useTenant($this->schoolA->id);
        $this->assertContains($stuA->id, Student::pluck('id')->toArray());
        $this->assertNotContains($stuB->id, Student::pluck('id')->toArray());
        $this->assertNull(Student::find($stuB->id));
    }

    /** سيناريو 2: لا يمكن تزوير tenant_id عبر mass assignment. */
    public function test_tenant_id_is_not_mass_assignable()
    {
        $this->useTenant($this->schoolA->id);
        $stu = Student::create([
            'name' => ['ar' => 'تزوير', 'en' => 'Forged'],
            'email' => 'forged@x.invalid', 'password' => Hash::make('x1234567'),
            'tenant_id' => $this->schoolB->id,           // محاولة تزوير
            'gender_id' => $this->refA['gender_id'],
            'nationalitie_id' => $this->refA['nationalitie_id'],
            'blood_id' => $this->refA['blood_id'],
            'Date_Birth' => '2010-01-01',
            'Grade_id' => $this->refA['grade']->id,
            'Classroom_id' => $this->refA['classroom']->id,
            'section_id' => $this->refA['section']->id,
            'parent_id' => $this->refA['parent']->id,
            'academic_year' => '2026',
        ]);
        $this->assertEquals($this->schoolA->id, $stu->fresh()->tenant_id);
        $this->assertNotEquals($this->schoolB->id, $stu->fresh()->tenant_id);
    }

    /** سيناريو 3: غياب سياق tenant يفشل مغلقاً (لا يُرجع كل المدارس). */
    public function test_missing_tenant_context_is_fail_closed()
    {
        $this->useTenant($this->schoolA->id);
        $this->makeStudent($this->refA);
        $this->useTenant($this->schoolB->id);
        $refB = $this->seedReference($this->schoolB->id);
        $this->makeStudent($refB);

        app(TenantContext::class)->clear();
        $this->assertEquals(0, Student::count());
    }

    /** سيناريو 9: ولي الأمر ضمن سياق مدرسته لا يصل لولي أمر مدرسة أخرى. */
    public function test_parent_isolated_by_tenant()
    {
        $this->useTenant($this->schoolA->id);
        $parentA = $this->refA['parent'];

        $this->useTenant($this->schoolB->id);
        $parentB = $this->seedReference($this->schoolB->id)['parent'];

        $this->useTenant($this->schoolA->id);
        $this->assertNotNull(My_Parent::find($parentA->id));
        $this->assertNull(My_Parent::find($parentB->id));
    }
}
