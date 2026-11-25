<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 9 — استيراد/تصدير معزز.
 *  - import_logs: أرشفة عمليات الاستيراد (من/متى/عدد/نتيجة/رابط تقرير أخطاء + rollback حتى 24س).
 *  - export_logs: أرشفة عمليات التصدير (تنتهي صلاحيتها بعد 7 أيام).
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('import_logs')) {
            Schema::create('import_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('entity', 40)->index();         // students/teachers/grades/...
                $table->string('original_filename');
                $table->string('stored_filename');
                $table->string('mode', 16)->default('upsert'); // upsert / insert_only / update_only
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('imported_rows')->default(0);
                $table->unsignedInteger('skipped_rows')->default(0);
                $table->unsignedInteger('error_rows')->default(0);
                $table->string('errors_file')->nullable();      // رابط تقرير أخطاء Excel
                $table->string('status', 16)->default('pending')->index(); // pending/processing/completed/failed
                $table->json('column_map')->nullable();         // خريطة الأعمدة المحفوظة
                $table->timestamp('rolled_back_at')->nullable();
                $table->json('rollback_snapshot')->nullable();  // معرّفات السجلات المُدرَجة لـ rollback
                $table->timestamps();
                $table->index(['tenant_id', 'created_at'], 'il_tenant_created_idx');
            });
        }

        if (!Schema::hasTable('export_logs')) {
            Schema::create('export_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('entity', 40)->index();
                $table->string('filename');
                $table->string('format', 8)->default('xlsx');  // xlsx/csv/pdf/zip
                $table->unsignedInteger('rows')->default(0);
                $table->string('status', 16)->default('pending')->index();
                $table->timestamp('expires_at')->nullable()->index();  // +7 أيام
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('import_logs');
    }
};
