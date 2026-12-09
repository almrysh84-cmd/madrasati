<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * عزل بنك الأسئلة بين المدارس:
 * - إضافة tenant_id لجدول question_bank (كان يفتقد العمود أصلاً).
 * - تعبئة الصفوف القديمة من tenant منشئ السؤال (created_by → teachers.tenant_id).
 * بعد هذا الترحيل يضيف نموذج QuestionBank سمة BelongsToTenant فتُفلتر كل
 * الاستعلامات تلقائياً بالمدرسة الحالية (و"is_shared" تعني المشاطة داخل
 * المدرسة نفسها فقط، لا عبر المدارس).
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('question_bank', 'tenant_id')) {
            Schema::table('question_bank', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                $table->index('tenant_id');
            });
        }

        // تعبئة رجعية: tenant السؤال = tenant المعلم الذي أنشأه
        DB::statement(
            'UPDATE question_bank qb
             SET tenant_id = (SELECT t.tenant_id FROM teachers t WHERE t.id = qb.created_by LIMIT 1)
             WHERE qb.tenant_id IS NULL'
        );
    }

    public function down()
    {
        if (Schema::hasColumn('question_bank', 'tenant_id')) {
            Schema::table('question_bank', function (Blueprint $table) {
                $table->dropIndex(['tenant_id']);
                $table->dropColumn('tenant_id');
            });
        }
    }
};
