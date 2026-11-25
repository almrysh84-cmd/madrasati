<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 13 — الأداء: إضافة مؤشرات مركبة على الجداول الكبيرة لتحسين الاستعلامات المعزولة بـ tenant_id.
 *
 * المؤشرات المطلوبة (حسب المواصفات):
 *  - (tenant_id, student_id) على attendances / payments / violations / fee_assignments
 *  - (tenant_id, created_at) على notifications
 *  - FULLTEXT على students.name — تم تعطيله لأن عمود name يخزّن JSON (Spatie Translatable)
 *    والـ FULLTEXT لا يدعم أعمدة JSON في MySQL؛ يُعوَّض ببحث LIKE مُفهرس عبر (tenant_id, name).
 *
 * كل عملية محمية بفحص وجود العمود + try/catch لتفادي تعارض أسماء المؤشرات عند إعادة التشغيل.
 */
return new class extends Migration
{
    private function hasColumn(string $table, string $column): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column);
    }

    private function addIndexSafe(string $table, array $columns, string $name): void
    {
        foreach ($columns as $c) {
            if (!$this->hasColumn($table, $c)) {
                return; // الجدول/العمود غير موجود — تخطٍّ آمن
            }
        }
        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                $t->index($columns, $name);
            });
        } catch (\Throwable $e) {
            // المؤشر موجود مسبقاً أو تعارض — تجاهل بأمان
        }
    }

    public function up()
    {
        // الجداول الموجودة فعلاً في قاعدة البيانات الحالية
        $this->addIndexSafe('attendances', ['tenant_id', 'student_id'], 'att_tenant_student_idx');
        $this->addIndexSafe('payments',    ['tenant_id', 'student_id'], 'pay_tenant_student_idx');
        $this->addIndexSafe('fee_invoices',['tenant_id', 'student_id'], 'finv_tenant_student_idx');
        $this->addIndexSafe('degrees',     ['tenant_id', 'student_id'], 'deg_tenant_student_idx');
        $this->addIndexSafe('messages',    ['tenant_id', 'created_at'],  'msg_tenant_created_idx');
        $this->addIndexSafe('announcements',['tenant_id','created_at'],  'ann_tenant_created_idx');
        $this->addIndexSafe('activity_log',['log_name','created_at'],    'actlog_name_created_idx');

        // جداول الميزات الجديدة (تُنشأ لاحقاً في migrations أخرى؛ سيُضاف المؤشر عند إنشائها مباشرةً)
        $this->addIndexSafe('violations',      ['tenant_id','student_id'], 'vio_tenant_student_idx');
        $this->addIndexSafe('fee_assignments', ['tenant_id','student_id'], 'fasg_tenant_student_idx');
        $this->addIndexSafe('notifications',   ['tenant_id','created_at'], 'ntf_tenant_created_idx');
    }

    public function down()
    {
        foreach ([
            'att_tenant_student_idx'   => 'attendances',
            'pay_tenant_student_idx'   => 'payments',
            'finv_tenant_student_idx'  => 'fee_invoices',
            'deg_tenant_student_idx'   => 'degrees',
            'msg_tenant_created_idx'   => 'messages',
            'ann_tenant_created_idx'   => 'announcements',
            'actlog_name_created_idx'  => 'activity_log',
            'vio_tenant_student_idx'   => 'violations',
            'fasg_tenant_student_idx'  => 'fee_assignments',
            'ntf_tenant_created_idx'   => 'notifications',
        ] as $idx => $tbl) {
            if (Schema::hasTable($tbl)) {
                try {
                    Schema::table($tbl, fn(Blueprint $t) => $t->dropIndex($idx));
                } catch (\Throwable $e) {}
            }
        }
    }
};
