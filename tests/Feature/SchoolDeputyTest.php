<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Student;
use App\Policies\StudentPolicy;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Database\SeedsReferenceData;
use Tests\TestCase;

/**
 * اختبارات دور نائب مدير المدرسة (قاعدة 4 من شكل النظام) — سيناريو 5.
 */
class SchoolDeputyTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsReferenceData;

    private Tenant $school;
    private User $admin;
    private User $deputy;
    private User $superAdmin;
    private array $ref;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = Tenant::create(['name' => 'Alnoor', 'slug' => 'alnoor', 'email' => 's@x.invalid', 'is_active' => true]);
        $this->ref = $this->seedReference($this->school->id);

        $mkUser = function (string $role) {
            return User::withoutGlobalScope('tenant')->create([
                'name' => $role, 'email' => $role . '@x.invalid',
                'password' => Hash::make('x1234567'), 'role' => $role, 'is_active' => true,
            ]);
        };
        $this->admin = $mkUser('admin');            $this->admin->tenant_id = $this->school->id; $this->admin->save();
        $this->deputy = $mkUser('school_deputy');   $this->deputy->tenant_id = $this->school->id; $this->deputy->save();
        $this->superAdmin = $mkUser('super_admin'); // مركزي بلا tenant_id
    }

    private function makeStudent(): Student
    {
        app(TenantContext::class)->set($this->school->id);
        return Student::create([
            'name' => ['ar' => 'طالب', 'en' => 'S'],
            'email' => uniqid('stu', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'gender_id' => $this->ref['gender_id'],
            'nationalitie_id' => $this->ref['nationalitie_id'],
            'blood_id' => $this->ref['blood_id'],
            'Date_Birth' => '2010-01-01',
            'Grade_id' => $this->ref['grade']->id,
            'Classroom_id' => $this->ref['classroom']->id,
            'section_id' => $this->ref['section']->id,
            'parent_id' => $this->ref['parent']->id,
            'academic_year' => '2026',
        ]);
    }

    /** النائب يملك صلاحيات تشغيلية مكافئة لـadmin (create/update). */
    public function test_deputy_can_create_and_update_students()
    {
        $policy = app(StudentPolicy::class);
        $this->assertTrue($policy->create($this->deputy));
        $this->assertTrue($policy->create($this->admin));

        $stu = $this->makeStudent();
        $this->assertTrue($policy->update($this->deputy, $stu));
        $this->assertTrue($policy->update($this->admin, $stu));
    }

    /** النائب لا يحذف (صلاحية محدودة)؛ الحذف للمدير فقط. */
    public function test_deputy_cannot_delete_students()
    {
        $stu = $this->makeStudent();
        $policy = app(StudentPolicy::class);
        $this->assertFalse($policy->delete($this->deputy, $stu));
        $this->assertTrue($policy->delete($this->admin, $stu));
    }

    /** النائب لا يصل لطلاب مدرسة أخرى (عزل tenant في الـpolicy). */
    public function test_deputy_cannot_access_other_school_student()
    {
        $school2 = Tenant::create(['name' => 'AlFajr', 'slug' => 'alfajr', 'email' => 's2@x.invalid', 'is_active' => true]);
        app(TenantContext::class)->set($school2->id);
        $refB = $this->seedReference($school2->id);
        $stuB = Student::create([
            'name' => ['ar' => 'طالب ب', 'en' => 'SB'],
            'email' => 'stub@x.invalid', 'password' => Hash::make('x1234567'),
            'gender_id' => $refB['gender_id'], 'nationalitie_id' => $refB['nationalitie_id'],
            'blood_id' => $refB['blood_id'], 'Date_Birth' => '2010-01-01',
            'Grade_id' => $refB['grade']->id, 'Classroom_id' => $refB['classroom']->id,
            'section_id' => $refB['section']->id, 'parent_id' => $refB['parent']->id,
            'academic_year' => '2026',
        ]);
        $policy = app(StudentPolicy::class);
        $this->assertFalse($policy->update($this->deputy, $stuB));
        $this->assertFalse($policy->delete($this->deputy, $stuB));
    }

    /** النائب لا يملك صلاحيات super_admin المركزية. */
    public function test_deputy_is_not_super_admin()
    {
        $this->assertNotEquals('super_admin', $this->deputy->role);
        $this->actingAs($this->deputy, 'web');
        $mid = new \App\Http\Middleware\CheckRole();
        $req = \Illuminate\Http\Request::create('/x');
        try {
            $mid->handle($req, fn () => 'ok', 'super_admin');
            $this->fail('deputy should be denied super_admin route');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }
    }

    /** super_admin يتجاوز كل فحوص الـpolicy (إدارة مركزية). */
    public function test_super_admin_bypasses_policy()
    {
        $policy = app(StudentPolicy::class);
        $this->assertTrue($policy->before($this->superAdmin, 'delete'));
    }
}
