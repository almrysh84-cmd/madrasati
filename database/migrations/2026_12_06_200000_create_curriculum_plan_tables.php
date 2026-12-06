<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * خطة المواد والصفوف والفصول — Feature 14.
 *
 * يُنشئ منظومة "المنهج الدراسي" per-tenant كجداول NEW بأسماء curriculum_* حتى
 * لا تلامس الجداول التشغيلية الموجودة (grades / sections / subjects) المربوطة
 * بـFK من student_grades / attendances / students. كل الجداول هنا إضافية (additive)
 * وidempotent (hasTable/hasColumn) وقابلة للتراجع.
 *
 * العلاقات:
 *   academic_years (موجودة، نضيف is_active/is_closed)
 *     └─ curriculum_terms (فصلان/فصول)              per-tenant
 *   curriculum_stages (ابتدائية/إعدادية/ثانوية)      per-tenant (tenant_id NULL = قالب مركزي)
 *     └─ curriculum_grades (12 صف افتراضياً)         per-tenant
 *        ├─ curriculum_tracks (علمي فقط — يدوي)     per-tenant
 *        └─ curriculum_sections (شعب — يدوي)        per-tenant
 *   curriculum_subjects (دليل المواد المركزي)        per-tenant (tenant_id NULL = قالب)
 *   curriculum_items (ربط مادة↔صف↔فصل↔مسار↔عام)    per-tenant + قيد فريد مركّب
 *     └─ curriculum_components (أجزاء المادة multi) per-tenant — يدوي فقط
 *   curriculum_templates / curriculum_template_items — تعريف القالب المركزي.
 *
 * ملاحظات تصميمية:
 *   - كل صف له مواده المستقلة لكل فصل (لا وراثة بين الفصل الأول والثاني).
 *   - لا تُنشأ مسارات/شعب/مكونات تلقائياً.
 *   - tenant_id NULL في stages/grades/subjects يُمثّل "القالب المركزي" الذي يُنسخ منه.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 0) توسيع academic_years الموجودة بأعمدة is_active / is_closed (إضافي آمن).
        if (Schema::hasTable('academic_years')) {
            Schema::table('academic_years', function (Blueprint $t) {
                if (!Schema::hasColumn('academic_years', 'is_active')) {
                    $t->boolean('is_active')->default(true)->after('is_current');
                }
                if (!Schema::hasColumn('academic_years', 'is_closed')) {
                    $t->boolean('is_closed')->default(false)->after('is_active');
                }
            });
            // فك القيد الفريد العام على name ليُسمح لكل مدرسة بعامها الخاص،
            // واستبداله بقيد مركّب (tenant_id, name). آمن: لا يحذف بيانات.
            $this->dropNamedConstraint('academic_years', 'academic_years_name_unique');
            if (! $this->constraintExists('academic_years', 'academic_years_tenant_name_unique')) {
                DB::statement('ALTER TABLE academic_years ADD CONSTRAINT academic_years_tenant_name_unique UNIQUE (tenant_id, name)');
            }
        }

        // 1) curriculum_stages — المراحل (ابتدائية/إعدادية/ثانوية).
        if (! Schema::hasTable('curriculum_stages')) {
            Schema::create('curriculum_stages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id')->nullable()->index(); // NULL = قالب مركزي
                $t->string('name', 80);
                $t->string('code', 40)->nullable();      // primary/preparatory/secondary
                $t->unsignedSmallInteger('order')->default(0);
                $t->timestamps();
                $t->unique(['tenant_id', 'code']);
            });
        }

        // 2) curriculum_grades — الصفوف داخل مرحلة.
        if (! Schema::hasTable('curriculum_grades')) {
            Schema::create('curriculum_grades', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id')->nullable()->index();
                $t->unsignedBigInteger('stage_id');
                $t->foreign('stage_id')->references('id')->on('curriculum_stages')->onDelete('cascade');
                $t->string('name', 80);
                $t->string('code', 40)->nullable();      // g1..g12
                $t->unsignedSmallInteger('order')->default(0);
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'stage_id', 'code']);
            });
        }

        // 3) curriculum_tracks — مسارات الثانوية (علمي فقط، لا أدبي) — يدوي فقط.
        if (! Schema::hasTable('curriculum_tracks')) {
            Schema::create('curriculum_tracks', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id');
                $t->unsignedBigInteger('grade_id');
                $t->foreign('grade_id')->references('id')->on('curriculum_grades')->onDelete('cascade');
                $t->string('name', 80);
                $t->string('code', 40)->nullable();
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'grade_id', 'code']);
            });
        }

        // 4) curriculum_sections — الشعب — يدوي فقط.
        if (! Schema::hasTable('curriculum_sections')) {
            Schema::create('curriculum_sections', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id');
                $t->unsignedBigInteger('grade_id');
                $t->unsignedBigInteger('track_id')->nullable();
                $t->foreign('grade_id')->references('id')->on('curriculum_grades')->onDelete('cascade');
                $t->foreign('track_id')->references('id')->on('curriculum_tracks')->onDelete('cascade');
                $t->string('name', 80);
                $t->string('code', 40)->nullable();
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'grade_id', 'name']);
            });
        }

        // 5) curriculum_subjects — دليل المواد (مركزي tenant_id NULL + نسخ لكل مدرسة).
        if (! Schema::hasTable('curriculum_subjects')) {
            Schema::create('curriculum_subjects', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id')->nullable()->index(); // NULL = قالب مركزي
                $t->string('name', 80);
                $t->string('code', 40)->nullable();      // quran/arabic/...
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'code']);        // NULL tenant = مركزي فريد بالكود
            });
        }

        // 6) curriculum_terms — الفصول الدراسية داخل عام.
        if (! Schema::hasTable('curriculum_terms')) {
            Schema::create('curriculum_terms', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id');
                $t->unsignedBigInteger('academic_year_id');
                $t->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $t->string('name', 60);
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->boolean('is_active')->default(false)->index();
                $t->unsignedSmallInteger('order')->default(1);
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'academic_year_id', 'name']);
            });
        }

        // 7) curriculum_items — ربط المادة بالصف/الفصل/المسار/العام (الجدول المحوري).
        if (! Schema::hasTable('curriculum_items')) {
            Schema::create('curriculum_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id');
                $t->unsignedBigInteger('academic_year_id');
                $t->unsignedBigInteger('term_id');
                $t->unsignedBigInteger('grade_id');
                $t->unsignedBigInteger('track_id')->nullable();
                $t->unsignedBigInteger('subject_id');
                $t->boolean('is_active')->default(true)->index();
                $t->enum('components_type', ['single', 'multi'])->default('single');
                $t->text('notes')->nullable();
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $t->foreign('term_id')->references('id')->on('curriculum_terms')->onDelete('cascade');
                $t->foreign('grade_id')->references('id')->on('curriculum_grades')->onDelete('cascade');
                $t->foreign('track_id')->references('id')->on('curriculum_tracks')->onDelete('cascade');
                $t->foreign('subject_id')->references('id')->on('curriculum_subjects')->onDelete('cascade');
                // قيد فريد: لا تتكرر نفس المادة لنفس (tenant, year, term, grade, track, subject).
                // ملاحظة pgsql: قيم NULL في track_id تُعتبَر متمايزة في UNIQUE العادي،
                // لذا نضيف partial unique منفصل للحالات بدون track.
                $t->unique(['tenant_id', 'academic_year_id', 'term_id', 'grade_id', 'track_id', 'subject_id'], 'ci_unique_with_track');
            });
            // قيد جزئي للصفوف بدون مسار (track_id IS NULL) ليُطبّق التفرد فعلياً.
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS ci_unique_no_track ON curriculum_items (tenant_id, academic_year_id, term_id, grade_id, subject_id) WHERE track_id IS NULL");
        }

        // 8) curriculum_components — أجزاء المادة (multi) — يدوي فقط.
        if (! Schema::hasTable('curriculum_components')) {
            Schema::create('curriculum_components', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tenant_id');
                $t->unsignedBigInteger('curriculum_item_id');
                $t->foreign('curriculum_item_id')->references('id')->on('curriculum_items')->onDelete('cascade');
                $t->string('name', 80);
                $t->unsignedSmallInteger('order')->default(1);
                $t->decimal('max_score', 6, 2)->default(100);
                $t->timestamps();
                $t->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
                $t->unique(['tenant_id', 'curriculum_item_id', 'name']);
            });
        }

        // 9) curriculum_templates — قوالب مركزية (سطر "default").
        if (! Schema::hasTable('curriculum_templates')) {
            Schema::create('curriculum_templates', function (Blueprint $t) {
                $t->id();
                $t->string('name', 80);
                $t->string('version', 20)->default('1.0');
                $t->boolean('is_default')->default(false);
                $t->timestamps();
            });
        }

        // 10) curriculum_template_items — بنود القالب: أي مادة افتراضية لأي نطاق.
        if (! Schema::hasTable('curriculum_template_items')) {
            Schema::create('curriculum_template_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('template_id');
                $t->foreign('template_id')->references('id')->on('curriculum_templates')->onDelete('cascade');
                $t->string('stage_code', 40);          // primary/preparatory/secondary
                $t->string('grade_code', 40);          // g1..g12
                $t->string('band', 20)->index();       // primary/preparatory/secondary
                $t->string('subject_code', 40);
                $t->boolean('is_active_default')->default(true);
                $t->timestamps();
                $t->unique(['template_id', 'grade_code', 'subject_code']);
            });
        }
    }

    public function down(): void
    {
        // التراجع بالترتيب العكسي للـFK.
        foreach (array_reverse([
            'curriculum_template_items', 'curriculum_templates', 'curriculum_components',
            'curriculum_items', 'curriculum_terms', 'curriculum_subjects',
            'curriculum_sections', 'curriculum_tracks', 'curriculum_grades', 'curriculum_stages',
        ]) as $table) {
            Schema::dropIfExists($table);
        }
        // أعمدة academic_years: نزيلها فقط إن موجودة (لا نلمس البيانات الأصلية).
        if (Schema::hasTable('academic_years')) {
            Schema::table('academic_years', function (Blueprint $t) {
                if (Schema::hasColumn('academic_years', 'is_closed')) { $t->dropColumn('is_closed'); }
                if (Schema::hasColumn('academic_years', 'is_active')) { $t->dropColumn('is_active'); }
            });
        }
    }

    private function constraintExists(string $table, string $name): bool
    {
        return (bool) DB::table('pg_constraint')
            ->where('conname', $name)
            ->where('conrelid', DB::raw("'$table'::regclass"))
            ->exists();
    }

    private function dropNamedConstraint(string $table, string $name): void
    {
        if ($this->constraintExists($table, $name)) {
            DB::statement("ALTER TABLE $table DROP CONSTRAINT $name");
        }
    }
};
