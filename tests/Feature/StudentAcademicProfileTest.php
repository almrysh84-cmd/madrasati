<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\My_Parent;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Database\SeedsReferenceData;
use Tests\TestCase;

/**
 * اختبارات الميزات الجديدة:
 *  - الملف الأكاديمي الموحد للطالب (ولي الأمر) مع عزل الصلاحيات.
 *  - تقديم/مراجعة مبرر الغياب.
 *
 * تُنفَّذ على قاعدة اختبار معزولة (madrasati_test) ضمن معاملات تُتراجع.
 */
class StudentAcademicProfileTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsReferenceData;

    private Tenant $school;
    private User $admin;
    private array $ref;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = Tenant::create(['name' => 'Tawfeek', 'slug' => 'tawfeek-test', 'email' => 't@x.invalid', 'is_active' => true]);
        $this->ref = $this->seedReference($this->school->id);

        $this->admin = User::withoutGlobalScope('tenant')->create([
            'name' => 'admin', 'email' => 'admin_t@x.invalid',
            'password' => Hash::make('x1234567'), 'role' => 'admin', 'is_active' => true,
        ]);
        $this->admin->tenant_id = $this->school->id;
        $this->admin->save();

        // middleware التعرّب يعيد توجيه GET إلى مسار غير مُسجَّل في بيئة الاختبار → نعطّله بأسماء الأصناف الكاملة
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);
    }

    private function makeChild(int $parentId): Student
    {
        app(TenantContext::class)->set($this->school->id);
        return Student::create([
            'name' => ['ar' => 'طالب', 'en' => 'S'],
            'email' => uniqid('stu', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'gender_id' => $this->ref['gender_id'],
            'nationalitie_id' => $this->ref['nationalitie_id'],
            'blood_id' => $this->ref['blood_id'],
            'Date_Birth' => '2012-01-01',
            'Grade_id' => $this->ref['grade']->id,
            'Classroom_id' => $this->ref['classroom']->id,
            'section_id' => $this->ref['section']->id,
            'parent_id' => $parentId,
            'academic_year' => '2025/2026',
        ]);
    }

    /** @test */
    public function parent_can_view_own_child_academic_profile()
    {
        $this->withoutMiddleware(['localeSessionRedirect', 'localizationRedirect', 'localeViewPath']);
        $parent = $this->ref['parent'];
        $child = $this->makeChild($parent->id);

        $resp = $this->actingAs($parent, 'parent')->get(route('sons.academic_profile', $child->id));
        $resp->assertOk();
        $resp->assertSee('الملف الأكاديمي');
        $resp->assertSee($child->getTranslation('name', 'ar'));
    }

    /** @test */
    public function parent_cannot_view_other_parent_child_profile()
    {
        $this->withoutMiddleware(['localeSessionRedirect', 'localizationRedirect', 'localeViewPath']);
        $otherParent = My_Parent::create([
            'email' => uniqid('op', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'Name_Father' => ['ar' => 'أب٢', 'en' => 'F2'],
            'National_ID_Father' => '99' . uniqid(),
            'Passport_ID_Father' => 'P' . uniqid(),
            'Phone_Father' => '0500000099',
            'Job_Father' => 'موظف',
            'Nationality_Father_id' => 1, 'Blood_Type_Father_id' => 1,
            'Address_Father' => 'صنعاء', 'Religion_Father_id' => 1,
            'Name_Mother' => 'أم٢', 'National_ID_Mother' => '88' . uniqid(),
            'Passport_ID_Mother' => 'PM' . uniqid(), 'Phone_Mother' => '0500000088',
            'Job_Mother' => 'موظفة', 'Nationality_Mother_id' => 1, 'Blood_Type_Mother_id' => 1,
            'Religion_Mother_id' => 1, 'Address_Mother' => 'صنعاء',
        ]);
        $otherChild = $this->makeChild($otherParent->id);

        // ولي الأمر الأول يحاول فتح ملف ابن ولي الأمر الآخر → يُعاد توجيهه (لا يرى الملف)
        $resp = $this->actingAs($this->ref['parent'], 'parent')->get(route('sons.academic_profile', $otherChild->id));
        $resp->assertRedirect(route('sons.index'));
        $resp->assertDontSee($otherChild->getTranslation('name', 'ar'));
    }

    /** @test */
    public function parent_can_submit_attendance_excuse_and_admin_can_review_it()
    {
        app(TenantContext::class)->set($this->school->id);
        $parent = $this->ref['parent'];
        $child = $this->makeChild($parent->id);

        $teacher = Teacher::create([
            'name' => ['ar' => 'معلم', 'en' => 'T'],
            'email' => uniqid('tch', true) . '@x.invalid',
            'password' => Hash::make('x1234567'),
            'Specialization_id' => 1, 'Gender_id' => 1,
            'Joining_Date' => '2024-01-01', 'Address' => 'صنعاء',
        ]);

        // سجل غياب
        $att = Attendance::create([
            'student_id' => $child->id,
            'grade_id' => $this->ref['grade']->id,
            'classroom_id' => $this->ref['classroom']->id,
            'section_id' => $this->ref['section']->id,
            'teacher_id' => $teacher->id,
            'attendence_date' => now()->format('Y-m-d'),
            'attendence_status' => false,
        ]);

        // ولي الأمر يقدّم المبرر
        $this->actingAs($parent, 'parent')
            ->post(route('sons.excuse.store', $att->id), ['excuse_reason' => 'مرض'])
            ->assertRedirect(route('sons.attendances'));

        $this->assertEquals('pending', Attendance::find($att->id)->excuse_status);
        $this->assertSame('مرض', Attendance::find($att->id)->excuse_reason);

        // الإدارة تعتمد المبرر
        $this->actingAs($this->admin, 'web')
            ->post(route('attendance.excuses.review', $att->id), ['decision' => 'approved'])
            ->assertRedirect();

        $fresh = Attendance::find($att->id);
        $this->assertEquals('approved', $fresh->excuse_status);
        $this->assertNotNull($fresh->excused_by);
        $this->assertEquals($this->admin->id, $fresh->excused_by);
    }

    /** @test */
    public function admin_dashboard_renders_follow_up_widget()
    {
        app(TenantContext::class)->set($this->school->id);
        $resp = $this->actingAs($this->admin, 'web')
            ->get(route('dashboard'));
        $resp->assertOk();
        $resp->assertSee('طلاب يحتاجون متابعة');
    }
}
