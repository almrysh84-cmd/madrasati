<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 5 — الحقول المخصصة.
 *  - custom_fields: تعريف حقول ديناميكية (text/number/date/select) + ترتيب + صلاحيات.
 *  - custom_field_values: قيم الحقول لكل سجل (polymorphic) — تُحمَّل في استعلام واحد (لا N+1).
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('custom_fields')) {
            Schema::create('custom_fields', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->string('applies_to', 40)->default('student');   // model class short name
                $table->string('label_ar');
                $table->string('label_en')->nullable();
                $table->string('key', 64)->index();                       // logical key
                $table->enum('type', ['text','number','date','select'])->default('text');
                $table->json('options')->nullable();                      // لـ select: خيارات عربية
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_required')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'applies_to', 'key'], 'cf_tenant_model_key_unique');
            });
        }

        if (!Schema::hasTable('custom_field_values')) {
            Schema::create('custom_field_values', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->unsignedBigInteger('custom_field_id')->index();
                $table->string('model_type', 60);
                $table->unsignedBigInteger('model_id');
                $table->text('value')->nullable();
                $table->timestamps();
                $table->unique(['custom_field_id', 'model_type', 'model_id'], 'cfv_field_model_unique');
                $table->index(['model_type', 'model_id'], 'cfv_model_idx');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_fields');
    }
};
