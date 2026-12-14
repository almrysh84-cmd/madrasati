<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * الواجهة تنص: «حد المحاولات فارغ = بلا حد»، والكود يتعامل مع null كـ"بلا حد"
 * (QuizService / QuizTakerController). لكن العمود كان NOT NULL فانهار إنشاء
 * الاختبار بـSQLSTATE[23502] عندما يترك المعلم الحقل فارغاً. نجعل العمود
 * يقبل null ليتطابق مع سلوك الواجهة والكود.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE quizzes ALTER COLUMN max_attempts DROP NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE quizzes ALTER COLUMN max_attempts SET NOT NULL');
    }
};
