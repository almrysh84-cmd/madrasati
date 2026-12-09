<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * توسيع نظام الواجبات:
 *  1) homework_questions: نوع السؤال + الخيارات + الإجابة الصحيحة (JSON) لدعم
 *     الاختيار من متعدد وصح/خطأ تفاعلياً مع التصحيح الآلي.
 *  2) homeworks.score: يصبح nullable (NULL/0 = واجب غير مقيّم بدرجة).
 *  3) homework_submissions: تسليمات الطالب (إجابات + ملف مرفوع + درجة + حالة).
 */
return new class extends Migration {
    public function up()
    {
        // 1) توسيع homework_questions
        if (Schema::hasTable('homework_questions')) {
            Schema::table('homework_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('homework_questions', 'question_type')) {
                    $table->enum('question_type', ['mcq_single', 'true_false', 'essay'])
                        ->default('mcq_single')->after('title');
                }
                if (!Schema::hasColumn('homework_questions', 'options_json')) {
                    $table->json('options_json')->nullable()->after('answers');
                }
                if (!Schema::hasColumn('homework_questions', 'correct_answers_json')) {
                    $table->json('correct_answers_json')->nullable()->after('right_answer');
                }
            });
        }

        // 2) homeworks.score nullable (دعم الواجبات غير المقيّمة) — SQL خام لعدم
        //    توفر doctrine/dbal. نُسقط قيد NOT NULL ونضبط القيمة الافتراضية NULL.
        if (Schema::hasTable('homeworks') && Schema::hasColumn('homeworks', 'score')) {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE homeworks ALTER COLUMN score DROP NOT NULL');
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE homeworks ALTER COLUMN score SET DEFAULT NULL');
        }

        // 3) جدول التسليمات
        if (!Schema::hasTable('homework_submissions')) {
            Schema::create('homework_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('homework_id')->constrained('homeworks')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->json('answers')->nullable();      // إجابات الأسئلة (للنوع question)
                $table->string('file_path')->nullable();  // ملف/صورة الإجابة المرفوع (للنوع file/image)
                $table->decimal('score', 6, 2)->nullable();
                $table->decimal('max_score', 6, 2)->nullable();
                $table->enum('status', ['submitted', 'graded', 'needs_review'])
                    ->default('submitted');
                $table->text('teacher_feedback')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('graded_at')->nullable();
                $table->timestamps();

                $table->unique(['homework_id', 'student_id']); // تسليم واحد لكل طالب
                $table->index('status');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('homework_submissions');
        // نحافظ على الأعمدة المُضافة لـ homework_questions/homeworks (للحفاظ على البيانات)
    }
};
