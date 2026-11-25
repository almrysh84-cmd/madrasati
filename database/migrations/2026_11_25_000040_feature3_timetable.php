<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 3 — جدول الحصص.
 *  - periods: فترات قابلة للتخصيص لكل مرحلة (رقم/بداية/نهاية/استراحة).
 *  - timetables: الحصص المسندة (شعبة×يوم×فترة×معلم×مادة×قاعة) مع دعم الحصص المزدوجة.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('periods')) {
            Schema::create('periods', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->unsignedBigInteger('Grade_id')->nullable()->index();   // null = لكل المراحل
                $table->unsignedTinyInteger('number');                          // 1,2,3...
                $table->time('start_time');
                $table->time('end_time');
                $table->boolean('is_break')->default(false);
                $table->string('name_ar', 60)->nullable();                      // الحصة الأولى...
                $table->timestamps();
                $table->unique(['tenant_id', 'Grade_id', 'number'], 'pd_tenant_grade_num_unique');
            });
        }

        if (!Schema::hasTable('timetables')) {
            Schema::create('timetables', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable();
                $table->unsignedBigInteger('Grade_id')->index();
                $table->unsignedBigInteger('Classroom_id')->index();
                $table->unsignedBigInteger('section_id')->index();
                $table->unsignedBigInteger('period_id')->index();
                $table->unsignedBigInteger('subject_id')->index();
                $table->unsignedBigInteger('teacher_id')->index();
                $table->string('day', 10)->index();   // saturday..friday
                $table->string('room', 60)->nullable();
                $table->unsignedTinyInteger('double_length')->default(1);      // 1 = عادية، 2 = مزدوجة
                $table->string('academic_year', 16)->nullable();
                $table->timestamps();
                $table->index(['tenant_id', 'section_id', 'day', 'period_id'], 'tt_section_day_period_idx');
                $table->index(['tenant_id', 'teacher_id', 'day', 'period_id'], 'tt_teacher_day_period_idx');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('periods');
    }
};
