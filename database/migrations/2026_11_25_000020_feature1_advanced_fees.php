<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 1 — الرسوم المتقدمة.
 *  - fee_types: أنواع رسوم قابلة للتخصيص (شهري/سنوي/مرة واحدة) من الواجهة.
 *  - fee_assignments: استحقاقات مُولَّدة دفعةً واحدة لشعبة (transaction + chunk).
 *  - payments.fee_assignment_id: ربط الدفعة بالاستحقاق لتتبع الدفعات الجزئية.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_types')) {
            Schema::create('fee_types', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('name_ar');
                $table->string('name_en')->nullable();
                $table->string('code', 64)->nullable()->index();   // مفتاح منطقي (tuition, bus, uniform...)
                $table->enum('frequency', ['one_time', 'monthly', 'termly', 'yearly'])->default('yearly');
                $table->decimal('amount', 10, 2)->default(0);       // المبلغ الافتراضي (YER)
                $table->unsignedBigInteger('Grade_id')->nullable()->index();   // اختياري: حصر بمرحلة
                $table->unsignedBigInteger('Classroom_id')->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->boolean('auto_generate')->default(false);   // توليد شهري تلقائي عبر Scheduler (Feature 11)
                $table->timestamps();
                $table->unique(['tenant_id', 'code'], 'ft_tenant_code_unique');
            });
        }

        if (!Schema::hasTable('fee_assignments')) {
            Schema::create('fee_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable();
                $table->unsignedBigInteger('fee_type_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('Grade_id')->nullable();
                $table->unsignedBigInteger('Classroom_id')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('academic_year', 16)->nullable();     // 2024/2025
                $table->string('term', 16)->nullable();              // first/second/summer
                $table->string('month', 7)->nullable();              // 2024-09 للرسوم الشهرية
                $table->decimal('amount', 10, 2)->default(0);        // المبلغ المستحق
                $table->decimal('paid_amount', 10, 2)->default(0);   // المدفوع جزئياً
                $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid')->index();
                $table->date('due_date')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'student_id'], 'fasg_tenant_student_idx');
                $table->unique(['fee_type_id', 'student_id', 'academic_year', 'term', 'month'], 'fa_unique_assignment');
            });
        }

        // ربط الدفعات بالاستحقاق (Feature 1 — دفعات جزئية)
        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'fee_assignment_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('fee_assignment_id')->nullable()->after('fee_invoice_id')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'fee_assignment_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex(['payments_fee_assignment_id_index']);
                $table->dropColumn('fee_assignment_id');
            });
        }
        Schema::dropIfExists('fee_assignments');
        Schema::dropIfExists('fee_types');
    }
};
