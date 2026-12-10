<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تخزين محتوى ملفات المرفقات داخل قاعدة البيانات (serverless-safe).
 *
 * على Vercel serverless، نظام الملفات مؤقت/للقراءة فقط → الملفات المرفوعة
 * إلى public_path لا تستمر بين الاستدعاءات فيفشل تنزيلها لاحقاً.
 * الحل الموثوق: حفظ المحتوى (base64) + نوع MIME + الحجم داخل جدول images،
 * فيُخدَّم التنزيل مباشرة من DB. (الحد الأقصى 10MB لكل ملف.)
 *
 * المطور: أحمد المريش
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->text('file_data')->nullable();          // محتوى الملف بصيغة base64
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['file_data', 'mime_type', 'file_size']);
        });
    }
};
