<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 2 — الانضباط والسلوك.
 *  - violation_types: أنواع مخالفات + إجراءات قابلة للتعريف من الواجهة (low/medium/high).
 *  - violations: سجل مخالفات الطالب مع الإجراء المتخذ والمُبلِّغ.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('violation_types')) {
            Schema::create('violation_types', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('name_ar');
                $table->string('name_en')->nullable();
                $table->enum('severity', ['low', 'medium', 'high'])->default('medium');
                $table->unsignedInteger('default_points')->default(1);   // وزن السلوك (للتقارير)
                $table->string('default_action_ar')->nullable();          // إجراء افتراضي
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['tenant_id', 'severity'], 'vt_tenant_severity_idx');
            });
        }

        if (!Schema::hasTable('violations')) {
            Schema::create('violations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable();
                $table->unsignedBigInteger('violation_type_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('Grade_id')->nullable()->index();
                $table->unsignedBigInteger('Classroom_id')->nullable();
                $table->unsignedBigInteger('section_id')->nullable();
                $table->enum('severity', ['low', 'medium', 'high'])->default('medium')->index();
                $table->unsignedInteger('points')->default(1);
                $table->string('action_taken_ar')->nullable();
                $table->text('note')->nullable();
                $table->date('occurred_on')->index();
                $table->unsignedBigInteger('reported_by')->nullable();   // المُبلِّغ (معلم/مدير)
                $table->string('reported_by_type', 24)->default('teacher');
                $table->boolean('parent_notified')->default(false);
                $table->timestamps();
                $table->index(['tenant_id', 'student_id'], 'vio_tenant_student_idx');
                $table->index(['tenant_id', 'occurred_on'], 'vio_tenant_date_idx');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('violations');
        Schema::dropIfExists('violation_types');
    }
};
