<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\Student;
use App\Models\image;
use App\Repository\StudentRepository;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Database\SeedsReferenceData;
use Tests\TestCase;

/**
 * اختبارات تخزين مرفقات الطالب (قاعدة 7 و 8) — سيناريوهات 10، 11.
 */
class StudentAttachmentTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsReferenceData;

    private Tenant $school;
    private Tenant $schoolB;
    private array $ref;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('upload_attachments');
        $this->school = Tenant::create(['name' => 'Alnoor', 'slug' => 'alnoor', 'email' => 's@x.invalid', 'is_active' => true]);
        $this->schoolB = Tenant::create(['name' => 'AlFajr', 'slug' => 'alfajr', 'email' => 's2@x.invalid', 'is_active' => true]);
        $this->ref = $this->seedReference($this->school->id);
    }

    private function storeRequest(array $overrides = [], array $files = []): Request
    {
        $req = Request::create('/students', 'POST', array_merge([
            'name_ar' => 'طالب جديد', 'name_en' => 'New Student',
            'gender_id' => $this->ref['gender_id'],
            'nationalitie_id' => $this->ref['nationalitie_id'],
            'blood_id' => $this->ref['blood_id'],
            'Date_Birth' => '2010-01-01',
            'Grade_id' => $this->ref['grade']->id,
            'Classroom_id' => $this->ref['classroom']->id,
            'section_id' => $this->ref['section']->id,
            'parent_id' => $this->ref['parent']->id,
            'academic_year' => '2026',
        ], $overrides));
        if ($files) {
            $req->files->add(['photos' => $files]);
        }
        return $req;
    }

    /** سيناريو 10: إضافة طالب بدون صورة تنجح (لا 500). */
    public function test_student_created_without_image()
    {
        app(TenantContext::class)->set($this->school->id);
        $repo = app(StudentRepository::class);
        $res = $repo->Store_Student($this->storeRequest());
        $this->assertNotNull($res);
        $this->assertEquals(1, Student::count());
        $stu = Student::first();
        $this->assertEquals($this->school->id, $stu->tenant_id);
    }

    /** سيناريو 10: إضافة طالب بصورة + اسم ملف عربي، يُخزَّن في مسار tenant/student-id. */
    public function test_student_created_with_arabic_named_image()
    {
        app(TenantContext::class)->set($this->school->id);
        $file = UploadedFile::fake()->create('صورة الطالب.jpg', 100, 'image/jpeg');
        $repo = app(StudentRepository::class);
        $repo->Store_Student($this->storeRequest([], [$file]));

        $stu = Student::first();
        $this->assertNotNull($stu);
        $img = image::where('imageable_id', $stu->id)->first();
        $this->assertNotNull($img, 'سجل الصورة أُنشئ');
        $expectedDir = 'tenants/' . $this->school->id . '/students/' . $stu->id;
        Storage::disk('upload_attachments')->assertExists($expectedDir . '/' . $img->filename);
    }

    /** سيناريو 11: تنزيل ملف مدرسة أخرى مرفوض (403). */
    public function test_download_other_tenant_file_denied()
    {
        app(TenantContext::class)->set($this->school->id);
        $file = UploadedFile::fake()->create('doc.jpg', 100, 'image/jpeg');
        $repo = app(StudentRepository::class);
        $repo->Store_Student($this->storeRequest([], [$file]));
        $stuA = Student::first();
        $img = image::where('imageable_id', $stuA->id)->first();

        // بدّل سياق المدرسة B وحاول تنزيل ملف طالب A → 403
        app(TenantContext::class)->set($this->schoolB->id);
        try {
            $repo->Download_attachment($stuA->id, $img->filename);
            $this->fail('يجب رفض تنزيل ملف مدرسة أخرى');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }
    }
}
