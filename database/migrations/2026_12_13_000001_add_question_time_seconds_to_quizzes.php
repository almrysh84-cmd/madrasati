<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * مدة السؤال الواحد بالثواني (إعداد الاختبار) — يُستخدم في مشغّل
 * سؤال-بسؤال مع انتقال تلقائي عند انتهاء وقت كل سؤال.
 * NULL = بلا مؤقّت (السلوك القديم: كل الأسئلة في صفحة واحدة).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedInteger('question_time_seconds')->nullable()->after('duration_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('question_time_seconds');
        });
    }
};
