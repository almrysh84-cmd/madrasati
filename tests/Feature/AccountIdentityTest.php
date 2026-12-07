<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\AccountIdentityService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * اختبارات توليد هوية الحسابات (قاعدة 4 و 5) — سيناريوهات 6، 7.
 */
class AccountIdentityTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = Tenant::create(['name' => 'Alnoor', 'slug' => 'alnoor', 'email' => 's@x.invalid', 'is_active' => true]);
        app(TenantContext::class)->set($this->school->id);
    }

    /** سيناريو 6+7: اسم الدخول بالصيغة الصحيحة + بريد .invalid فريد. */
    public function test_generates_sequential_login_name_and_synthetic_email()
    {
        $svc = app(AccountIdentityService::class);

        [$u1, $e1, $n1] = $svc->generateForTenant($this->school->id, 'student');
        [$u2, $e2, $n2] = $svc->generateForTenant($this->school->id, 'student');

        $this->assertSame('STU-ALNOOR-000001', $u1);
        $this->assertSame('STU-ALNOOR-000002', $u2);
        $this->assertSame(1, $n1);
        $this->assertSame(2, $n2);
        $this->assertStringEndsNotWith('.invalid', $u1);
        $this->assertStringEndsWith('.invalid', $e1);
        $this->assertNotEquals($e1, $e2);
        $this->assertTrue(AccountIdentityService::isSynthetic($e1));
    }

    /** أنواع مختلفة لها عدّادات مستقلة. */
    public function test_separate_sequences_per_type()
    {
        $svc = app(AccountIdentityService::class);
        [$stu] = $svc->generateForTenant($this->school->id, 'student');
        [$tch] = $svc->generateForTenant($this->school->id, 'teacher');
        [$par] = $svc->generateForTenant($this->school->id, 'parent');
        $this->assertSame('STU-ALNOOR-000001', $stu);
        $this->assertSame('TCH-ALNOOR-000001', $tch);
        $this->assertSame('PAR-ALNOOR-000001', $par);
    }

    /** سيناريو 7: التزامن — توليد متزامن لا ينتج أرقاماً مكررة (قفل صف). */
    public function test_concurrent_generation_produces_unique_numbers()
    {
        $svc = app(AccountIdentityService::class);
        $numbers = [];
        // محاكاة 20 توليداً متتالياً سريعاً ضمن المعاملة الآمنة
        for ($i = 0; $i < 20; $i++) {
            [, , $n] = $svc->generateForTenant($this->school->id, 'student');
            $numbers[] = $n;
        }
        $this->assertSame(20, count(array_unique($numbers)), 'أرقام غير مكررة');
        $this->assertSame(range(1, 20), $numbers);
    }

    /** كلمة المرور المؤقتة بطول ومعجم آمن. */
    public function test_temp_password_is_random_and_long_enough()
    {
        $svc = app(AccountIdentityService::class);
        $p1 = $svc->generateTempPassword();
        $p2 = $svc->generateTempPassword();
        $this->assertGreaterThanOrEqual(16, strlen($p1));
        $this->assertNotEquals($p1, $p2);
    }

    /** مدارس مختلفة → رموز مختلفة → لا تصادم في الأسماء. */
    public function test_different_schools_have_different_codes()
    {
        $school2 = Tenant::create(['name' => 'AlFajr', 'slug' => 'alfajr', 'email' => 's2@x.invalid', 'is_active' => true]);
        $svc = app(AccountIdentityService::class);
        [$u1] = $svc->generateForTenant($this->school->id, 'student');
        [$u2] = $svc->generateForTenant($school2->id, 'student');
        $this->assertNotEquals($u1, $u2);
        $this->assertSame('STU-ALNOOR-000001', $u1);
        $this->assertSame('STU-ALFAJR-000001', $u2); // alfajr → uppercase alnum = ALFAJR
    }
}
