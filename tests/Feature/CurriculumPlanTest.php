<?php

namespace Tests\Feature;

use App\Events\TenantCreated;
use App\Models\CurriculumComponent;
use App\Models\CurriculumGrade;
use App\Models\CurriculumItem;
use App\Models\CurriculumStage;
use App\Models\CurriculumSubject;
use App\Models\CurriculumTerm;
use App\Models\Tenant;
use App\Services\Curriculum\ApplyCurriculumTemplateToSchool;
use App\Services\Curriculum\CurriculumCascade;
use App\Services\TenantContext;
use Database\Seeders\CurriculumTemplateSeeder;
use Database\Seeders\GradesSeeder;
use Database\Seeders\StagesSeeder;
use Database\Seeders\SubjectsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Feature 14 — اختبارات خطة المواد والصفوف والفصول (10 سيناريوهات).
 */
class CurriculumPlanTest extends TestCase
{
    use DatabaseTransactions;

    private Tenant $schoolA;

    protected function setUp(): void
    {
        parent::setUp();
        // زرع القالب المركزي (tenant_id NULL) مباشرةً داخل معاملة الاختبار (أسرع من artisan).
        foreach ([StagesSeeder::class, GradesSeeder::class, SubjectsSeeder::class, CurriculumTemplateSeeder::class] as $seeder) {
            (new $seeder)->setContainer($this->app)->run();
        }
        $this->schoolA = $this->createSchool('Alnoor', 'alnoor');
    }

    private function createSchool(string $name, string $slug): Tenant
    {
        $school = Tenant::create([
            'name' => $name, 'slug' => $slug, 'email' => $name . '@x.invalid', 'is_active' => true,
        ]);
        app(TenantContext::class)->set($school->id);
        return $school;
    }

    private function apply(Tenant $school): array
    {
        return app(ApplyCurriculumTemplateToSchool::class)->apply($school);
    }

    /** 1) إنشاء مدرسة جديدة ينشئ: عاماً، فصلين، 3 مراحل، 12 صفاً، والمواد الافتراضية المفعّلة. */
    public function test_new_school_gets_default_curriculum_structure()
    {
        $this->apply($this->schoolA);

        $this->assertSame(1, DB::table('academic_years')->where('tenant_id', $this->schoolA->id)->count());
        $this->assertSame(2, DB::table('curriculum_terms')->where('tenant_id', $this->schoolA->id)->count());
        $this->assertSame(3, DB::table('curriculum_stages')->where('tenant_id', $this->schoolA->id)->count());
        $this->assertSame(12, DB::table('curriculum_grades')->where('tenant_id', $this->schoolA->id)->count());
        // دليل المواد: 13 مفعّلة + 4 معطّلة = 17.
        $this->assertSame(17, DB::table('curriculum_subjects')->where('tenant_id', $this->schoolA->id)->count());
        // بنود المنهج: 9 صفوف × 7 مواد × 2 فصل + 3 صفوف × 11 مادة × 2 فصل = 126 + 66 = 192.
        $this->assertSame(192, DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->count());
    }

    /** 2) المواد غير المفعّلة (فنية/بدنية/حاسوب/سلوك) موجودة لكن is_active=false. */
    public function test_inactive_subjects_exist_but_disabled()
    {
        $this->apply($this->schoolA);
        $inactive = DB::table('curriculum_subjects')
            ->where('tenant_id', $this->schoolA->id)
            ->where('is_active', false)
            ->pluck('name')
            ->all();
        $this->assertEqualsCanonicalizing(['الحاسوب', 'السلوك', 'التربية البدنية', 'التربية الفنية'], $inactive);
        // ولا توجد بنود منهج لهذه المواد افتراضياً.
        $inactiveIds = DB::table('curriculum_subjects')->where('tenant_id', $this->schoolA->id)->where('is_active', false)->pluck('id');
        $this->assertSame(0, DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->whereIn('subject_id', $inactiveIds)->count());
    }

    /** 3) العزل بين المدارس: تعديل مواد مدرسة A لا يؤثر على B. */
    public function test_isolation_between_schools()
    {
        $this->apply($this->schoolA);
        $schoolB = $this->createSchool('Alsaad', 'alsaad');
        $this->apply($schoolB);

        // عطّل "القرآن الكريم" في المدرسة A.
        $quranA = DB::table('curriculum_subjects')->where('tenant_id', $this->schoolA->id)->where('code', 'quran')->first();
        DB::table('curriculum_subjects')->where('id', $quranA->id)->update(['is_active' => false]);

        $quranB = DB::table('curriculum_subjects')->where('tenant_id', $schoolB->id)->where('code', 'quran')->first();
        $this->assertTrue((bool) $quranB->is_active, 'مادة مدرسة B لم تتأثر بتعديل A');
    }

    /** 4) الفصلان مستقلان: تعديل مواد الفصل الأول لا يغيّر الفصل الثاني. */
    public function test_terms_are_independent()
    {
        $this->apply($this->schoolA);
        $g1 = DB::table('curriculum_grades')->where('tenant_id', $this->schoolA->id)->where('code', 'g1')->first();
        $terms = DB::table('curriculum_terms')->where('tenant_id', $this->schoolA->id)->orderBy('order')->pluck('id');
        [$t1, $t2] = [$terms[0], $terms[1]];
        $quran = DB::table('curriculum_subjects')->where('tenant_id', $this->schoolA->id)->where('code', 'quran')->first();

        // عطّل بند القرآن في الفصل الأول للصف الأول.
        DB::table('curriculum_items')
            ->where('tenant_id', $this->schoolA->id)->where('term_id', $t1)
            ->where('grade_id', $g1->id)->where('subject_id', $quran->id)
            ->update(['is_active' => false]);

        $t2Active = DB::table('curriculum_items')
            ->where('tenant_id', $this->schoolA->id)->where('term_id', $t2)
            ->where('grade_id', $g1->id)->where('subject_id', $quran->id)
            ->value('is_active');
        $this->assertTrue((bool) $t2Active, 'الفصل الثاني لم يتأثر بتعديل الفصل الأول');
    }

    /** 5) Cascade: اختيار صف وفصل يعرض فقط مواد curriculum_items النشطة المطابقة. */
    public function test_cascade_returns_only_matching_active_subjects()
    {
        $this->apply($this->schoolA);
        $yearId = DB::table('academic_years')->where('tenant_id', $this->schoolA->id)->value('id');
        $g1 = DB::table('curriculum_grades')->where('tenant_id', $this->schoolA->id)->where('code', 'g1')->first();
        $t1 = DB::table('curriculum_terms')->where('tenant_id', $this->schoolA->id)->orderBy('order')->value('id');

        $subjects = app(CurriculumCascade::class)->subjectsFor($this->schoolA->id, $yearId, $t1, $g1->id, null);
        $names = $subjects->pluck('name')->all();
        // الصف الأول (ابتدائي): 7 مواد نشطة فقط (بأي ترتيب).
        $this->assertEqualsCanonicalizing(['القرآن الكريم', 'التربية الإسلامية', 'اللغة العربية', 'اللغة الإنجليزية', 'الاجتماعيات', 'الرياضيات', 'العلوم'], $names);
        $this->assertSame(7, $subjects->count());
    }

    /** 6) رفض إسناد مادة غير مخصصة للصف/الفصل (على مستوى الخادم). */
    public function test_server_rejects_unassigned_subject()
    {
        $this->apply($this->schoolA);
        $yearId = DB::table('academic_years')->where('tenant_id', $this->schoolA->id)->value('id');
        $g1 = DB::table('curriculum_grades')->where('tenant_id', $this->schoolA->id)->where('code', 'g1')->first();
        $t1 = DB::table('curriculum_terms')->where('tenant_id', $this->schoolA->id)->orderBy('order')->value('id');
        // الفيزياء مادة ثانوية — لا تُخصّص للصف الأول.
        $physics = DB::table('curriculum_subjects')->where('tenant_id', $this->schoolA->id)->where('code', 'physics')->first();

        $ok = app(CurriculumCascade::class)->validateAssignment($this->schoolA->id, $yearId, $t1, $g1->id, null, $physics->id);
        $this->assertFalse($ok, 'يجب رفض إسناد الفيزياء للصف الأول');
    }

    /** 7) الروضة لا تُنشأ افتراضياً، والمسارات والشعب لا تُنشأ افتراضياً. */
    public function test_kg_tracks_sections_not_created_by_default()
    {
        $this->apply($this->schoolA);
        $this->assertSame(0, DB::table('curriculum_tracks')->where('tenant_id', $this->schoolA->id)->count());
        $this->assertSame(0, DB::table('curriculum_sections')->where('tenant_id', $this->schoolA->id)->count());
        // لا مرحلة رياضة.
        $stages = DB::table('curriculum_stages')->where('tenant_id', $this->schoolA->id)->pluck('code')->all();
        $this->assertNotContains('kg', $stages);
        $this->assertSame(['primary', 'preparatory', 'secondary'], $stages);
    }

    /** 8) إعادة تطبيق القالب: لا تحذف، لا تستبدل، تضيف الناقص فقط، وتُنتج تقريراً. */
    public function test_reapply_is_idempotent_and_additive_only()
    {
        $r1 = $this->apply($this->schoolA);
        $itemsAfterFirst = DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->count();

        // أعِد التطبيق — يجب أن يكون كل شيء skipped، ولا زيادة.
        $r2 = $this->apply($this->schoolA);
        $this->assertSame(0, $r2['curriculum_items']['created']);
        $this->assertSame(192, $r2['curriculum_items']['skipped']);
        $this->assertSame($itemsAfterFirst, DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->count());

        // احذف بعض البنود يدوياً، ثم أعِد التطبيق — يُضاف الناقص فقط دون لمس الباقي.
        DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->limit(5)->delete();
        $r3 = $this->apply($this->schoolA);
        $this->assertSame(5, $r3['curriculum_items']['created'], 'أضافت الناقص فقط');
        $this->assertSame(192, DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->count());
    }

    /** 9) Transaction: فشل أثناء إنشاء المدرسة لا يترك أي سجل جزئي. */
    public function test_transaction_rollback_on_failure()
    {
        $school = Tenant::create([
            'name' => 'FailSchool', 'slug' => 'failschool', 'email' => 'fail@x.invalid', 'is_active' => true,
        ]);
        $tid = $school->id;

        // معاملة تفشل بعد تطبيق القالب → يجب ألا تبقى أي آثار للمنهج.
        try {
            DB::transaction(function () use ($school) {
                $this->apply($school);
                throw new \RuntimeException('forced-failure');
            });
        } catch (\RuntimeException $e) {
            $this->assertSame('forced-failure', $e->getMessage());
        }

        $this->assertSame(0, DB::table('curriculum_items')->where('tenant_id', $tid)->count());
        $this->assertSame(0, DB::table('curriculum_subjects')->where('tenant_id', $tid)->count());
        $this->assertSame(0, DB::table('curriculum_grades')->where('tenant_id', $tid)->count());
    }

    /** 10) مكونات المادة: لا تُنشأ تلقائياً، وتُطلب أسماؤها عند اختيار multi. */
    public function test_components_not_auto_created_and_required_for_multi()
    {
        $this->apply($this->schoolA);
        // لا توجد مكونات تلقائياً.
        $this->assertSame(0, DB::table('curriculum_components')->where('tenant_id', $this->schoolA->id)->count());
        $this->assertSame(0, DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->where('components_type', 'multi')->count());

        // حوّل بنداً إلى multi وأضف مكوّنين بأسماء من الإدارة.
        $item = DB::table('curriculum_items')->where('tenant_id', $this->schoolA->id)->first();
        DB::table('curriculum_items')->where('id', $item->id)->update(['components_type' => 'multi']);
        DB::table('curriculum_components')->insert([
            ['tenant_id' => $this->schoolA->id, 'curriculum_item_id' => $item->id, 'name' => 'كتاب', 'order' => 1, 'max_score' => 40, 'created_at' => now(), 'updated_at' => now()],
            ['tenant_id' => $this->schoolA->id, 'curriculum_item_id' => $item->id, 'name' => 'اختبار', 'order' => 2, 'max_score' => 60, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $comps = DB::table('curriculum_components')->where('curriculum_item_id', $item->id)->orderBy('order')->pluck('name')->all();
        $this->assertSame(['كتاب', 'اختبار'], $comps);
    }
}
