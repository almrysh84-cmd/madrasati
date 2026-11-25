<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 10 — الترقية التلقائية للفصول.
 *  - academic_years: السنوات الدراسية (الحالية/الجديدة + is_current).
 *  تعتمد على جداول promotions/promotion_logs الموجودة مسبقاً.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('name', 16)->unique();   // 2024/2025
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('is_current')->default(false)->index();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('academic_years');
    }
};
