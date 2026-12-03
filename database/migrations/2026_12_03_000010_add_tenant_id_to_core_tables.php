<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 13 — Multi-School: إضافة tenant_id لكل الجداول الأساسية.
 *
 * النماذج المرجعية العامة (genders/nationalities/type__bloods/religions/specializations)
 * تبقى مشتركة بين كل المدارس لأنها قوائم وطنية ثابتة.
 *
 * أما البيانات المملوكة للمدرسة (طلاب/معلمون/أولياء/مراحل/صفوف/شعب/مواد/واجبات/
 * اختبارات/أسئلة/حضور/درجات/إعلانات/رسوم/مدفوعات/ترقيات/إعدادات...) فيُضاف لها
 * tenant_id ليُعزل كل سجل بمدرسته عبر global scope في trait BelongsToTenant.
 *
 * المigration آمن: يضيف العمود nullable إن لم يكن موجوداً، ثم يعبّئ الموجود بـ tenant_id=1
 * (المدرسة الافتراضية) كي لا تنكسر البيانات الحالية أحادية المدرسة.
 */
return new class extends Migration {
    /** الجداول المملوكة للمدرسة (tenant-scoped). */
    private const TENANT_TABLES = [
        // حسابات الدخول
        'users', 'teachers', 'students', 'my__parents',
        // الهيكل الأكاديمي
        'grades', 'classrooms', 'sections', 'subjects', 'teacher_section',
        // التقييم والواجبات والاختبارات
        'homeworks', 'homework_questions', 'quizzes', 'questions', 'degrees', 'student_grades',
        // الحضور
        'attendances',
        // الإعلانات والمكتبة
        'announcements', 'libraries', 'online_classes', 'images',
        // الرسوم والمدفوعات
        'fee_invoices', 'fees', 'payments', 'payment_students', 'processing_fees',
        'receipt_students', 'student_accounts', 'fund_accounts',
        // الترقية
        'promotions', 'promotion_logs',
        // الإعدادات والمرفقات والرسائل
        'settings', 'parent_attachments', 'messages',
    ];

    public function up(): void
    {
        // ضمان وجود المدرسة الافتراضية (tenant_id=1) قبل الـbackfill
        DB::table('tenants')->updateOrInsert(
            ['id' => 1],
            [
                'name'     => 'المدرسة الافتراضية',
                'slug'     => 'default',
                'email'    => 'default@madrasati.app',
                'plan'     => 'free',
                'is_active'=> true,
                'settings' => json_encode(['tagline' => 'منصة مور المدرسية'], JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]
        );

        foreach (self::TENANT_TABLES as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if (!Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('tenant_id')->nullable()->after('id');
                    $t->index('tenant_id');
                });
            }
            // backfill البيانات الموجودة إلى المدرسة الافتراضية
            DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => 1]);
        }
    }

    public function down(): void
    {
        foreach (self::TENANT_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropIndex(['tenant_id']);
                    $t->dropColumn('tenant_id');
                });
            }
        }
    }
};
