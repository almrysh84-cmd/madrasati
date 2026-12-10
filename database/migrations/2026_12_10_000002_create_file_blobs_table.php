<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تخزين محتوى ملفات المكتبة/الواجبات/التسليمات داخل DB (serverless-safe).
 *
 * على Vercel serverless نظام الملفات مؤقت، فالملفات المرفوعة إلى upload_attachments
 * (public_path) لا تستمر بين الاستدعاءات. هذا الجدول المركزي يخزّن المحتوى (base64)
 * مفتاحه المسار النسبي، فيخدم أي تنزيل (library/homework/submissions) من DB أولاً
 * ثم القرص كـfallback للبيئات غير serverless.
 *
 * المطور: أحمد المريش
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_blobs', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500)->unique();     // المسار النسبي على القرص (مفتاح)
            $table->text('file_data')->nullable();     // المحتوى base64
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_blobs');
    }
};
