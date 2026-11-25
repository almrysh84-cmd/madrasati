<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 11 — الأتمتة: سجل تشغيل المهام المجدولة.
 * يعرض آخر تشغيل ونتيجته لكل مهمة، مع تمكين/تعطيل من الواجهة.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('scheduled_task_runs')) {
            Schema::create('scheduled_task_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('name', 64)->unique();        // fee.daily / absence.daily ...
                $table->string('description_ar', 200)->nullable();
                $table->string('cron', 64)->nullable();
                $table->boolean('enabled')->default(true)->index();
                $table->timestamp('last_run_at')->nullable();
                $table->string('last_result', 20)->default('never'); // success/failed/never
                $table->text('last_error')->nullable();
                $table->unsignedInteger('last_duration_ms')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('scheduled_task_runs');
    }
};
