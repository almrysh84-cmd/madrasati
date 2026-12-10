<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول النسخ الاحتياطية — يخزّن ناتج نسخ قاعدة البيانات داخل DB نفسه
 * (serverless-safe: قرص Vercel للقراءة فقط، فلا يمكن الاعتماد على ملفات zip).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('name');             // اسم النسخة (مع الطابع الزمني)
            $table->string('filename');         // اسم الملف للتنزيل (*.sql.gz)
            $table->unsignedBigInteger('size'); // حجم المحتوى بالبايت
            $table->binary('file_data');        // المحتوى المضغوط (gzipped SQL)
            $table->unsignedInteger('rows')->default(0);
            $table->unsignedInteger('tables')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
