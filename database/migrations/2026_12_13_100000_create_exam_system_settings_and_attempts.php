<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نظام الاختبارات الاحترافي (مستوحى من MegaExams):
 *
 * 1) إعدادات مرنة على quizzes: رمز وصول، نوع المؤقّت، إخفاء المؤقّت/شريط
 *    التقدّم، السماح بالرجوع، سحب عدد عشوائي من الأسئلة، متى تظهر الإجابات،
 *    التسليم التلقائي عند تكرار الخروج، تعليمات، كاميرا اختيارية.
 *
 * 2) جدول exam_attempts: محاولة واحدة معلّمة لكل أداء — Snapshot لترتيب
 *    الأسئلة/الخيارات عند البدء، سجل تدقيق (audit_log)، عدّاد الخروج،
 *    نبض (last_seen_at) وتقدّم الطالب (progress_json) لمراقبة المعلم،
 *    وتمديد وقت من المعلم (extended_seconds).
 *
 * 3) degrees.attempt_id لربط الدرجة بالمحاولة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('access_code', 20)->nullable()->after('question_time_seconds');
            $table->string('timer_type', 20)->default('per_question')->after('access_code'); // per_question | total
            $table->boolean('hide_timer')->default(false)->after('timer_type');
            $table->boolean('hide_progress')->default(false)->after('hide_timer');
            $table->boolean('allow_back')->default(true)->after('hide_progress');
            $table->unsignedInteger('random_count')->nullable()->after('allow_back');
            $table->string('show_answers', 20)->default('immediately')->after('random_count'); // immediately | after_teacher | never
            $table->unsignedInteger('auto_submit_exits')->nullable()->after('show_answers');
            $table->text('instructions')->nullable()->after('auto_submit_exits');
            $table->boolean('camera_enabled')->default(false)->after('instructions');
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('quizze_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->string('status', 20)->default('in_progress'); // in_progress | submitted | terminated
            $table->json('question_order')->nullable();  // Snapshot: ترتيب أسئلة هذه المحاولة
            $table->json('option_order')->nullable();    // Snapshot: {qid: [خيارات مخلوطة]}
            $table->unsignedInteger('exit_count')->default(0);
            $table->timestamp('last_exit_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('progress_json')->nullable();   // {answers, idx, times} — حفظ تلقائي + مراقبة
            $table->json('audit_log')->nullable();       // سجل التدقيق: أحداث الخروج والإجراءات
            $table->unsignedInteger('extended_seconds')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->timestamps();

            $table->index(['quizze_id', 'student_id']);
            $table->index('status');
        });

        Schema::table('degrees', function (Blueprint $table) {
            $table->unsignedBigInteger('attempt_id')->nullable()->after('quizze_id');
            $table->index('attempt_id');
        });
    }

    public function down(): void
    {
        Schema::table('degrees', function (Blueprint $table) {
            $table->dropIndex(['attempt_id']);
            $table->dropColumn('attempt_id');
        });
        Schema::dropIfExists('exam_attempts');
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn([
                'access_code', 'timer_type', 'hide_timer', 'hide_progress',
                'allow_back', 'random_count', 'show_answers',
                'auto_submit_exits', 'instructions', 'camera_enabled',
            ]);
        });
    }
};
