<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 14 — إصلاحات عزل متعدد المستأجرين (tenant isolation) المكتشفة بالتدقيق.
 *
 * 1) announcements.created_by كان FK→users.id، لكن المعلم (guard=teacher،
 *    model=Teacher) ينشئ الإعلان فيُكتَب معرّفه في created_by → خرق FK → 500.
 *    نُسقط FK ونُبقي created_by كعدد صرف (مع creator_type كمُتعدد الأشكال).
 *
 * 2) quiz_attempts / quiz_answers بلا tenant_id → تسريب عبر المدارس. نُضيف
 *    tenant_id + نعبّئه من quiz/student المرتبطة، ثم نُضيف BelongsToTenant
 *    للنموذجين (في تعديل منفصل للكود).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) إعلانات: إسقاط FK على created_by.
        if (Schema::hasTable('announcements')) {
            $this->dropNamedConstraint('announcements', 'announcements_created_by_foreign');
        }

        // 2) quiz_attempts: إضافة tenant_id + تعبئة من quiz المرتبط.
        if (Schema::hasTable('quiz_attempts') && ! Schema::hasColumn('quiz_attempts', 'tenant_id')) {
            Schema::table('quiz_attempts', function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->index();
            });
            // backfill من quizzes (التي لها tenant_id).
            DB::statement("UPDATE quiz_attempts a SET tenant_id = q.tenant_id FROM quizzes q WHERE a.quiz_id = q.id");
        }

        // 3) quiz_answers: إضافة tenant_id + تعبئة من المحاولة المرتبطة.
        if (Schema::hasTable('quiz_answers') && ! Schema::hasColumn('quiz_answers', 'tenant_id')) {
            Schema::table('quiz_answers', function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->index();
            });
            DB::statement("UPDATE quiz_answers ans SET tenant_id = att.tenant_id FROM quiz_attempts att WHERE ans.quiz_attempt_id = att.id");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quiz_answers') && Schema::hasColumn('quiz_answers', 'tenant_id')) {
            Schema::table('quiz_answers', fn(Blueprint $t) => $t->dropColumn('tenant_id'));
        }
        if (Schema::hasTable('quiz_attempts') && Schema::hasColumn('quiz_attempts', 'tenant_id')) {
            Schema::table('quiz_attempts', fn(Blueprint $t) => $t->dropColumn('tenant_id'));
        }
        // ملاحظة: لا نُعيد FK announcementscreated_by→users لأن ذلك يعيد الخرق.
    }

    private function dropNamedConstraint(string $table, string $name): void
    {
        $exists = DB::table('pg_constraint')
            ->where('conname', $name)
            ->where('conrelid', DB::raw("'$table'::regclass"))
            ->exists();
        if ($exists) {
            DB::statement("ALTER TABLE $table DROP CONSTRAINT $name");
        }
    }
};
