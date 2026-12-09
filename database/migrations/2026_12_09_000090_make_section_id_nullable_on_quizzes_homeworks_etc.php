<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * جعل section_id قابلاً للـ null في الجداول التي تُتيح إنشاء عنصر لصفٍ كامل
 * دون قصره على قسم محدد (اختبارات، واجبات، حصص إلكترونية، ملفات المكتبة).
 *
 * السبب: المخطط كان يفرض NOT NULL على section_id، بينما النماذج تُعامل القسم
 * كاختياري (مثل واجب المعلم labeled "(اختياري)"). فعند ترك القسم فارغاً كان
 * الحفظ يُرفض بسبب قيد NOT NULL. هنا نُسقط القيد فقط دون مسّ المفتاح الأجنبي.
 *
 * ملاحظة: تعمل على PostgreSQL (ALTER COLUMN ... DROP NOT NULL).
 */
return new class extends Migration {
    private array $tables = ['quizzes', 'homeworks', 'online_classes', 'libraries'];

    public function up(): void
    {
        foreach ($this->tables as $tbl) {
            if (!Schema::hasTable($tbl) || !Schema::hasColumn($tbl, 'section_id')) {
                continue;
            }
            // التأكد أن العمود فعلاً NOT NULL قبل التغيير (تفادي إعادة تطبيق لا لزوم لها)
            $row = DB::selectOne(
                "SELECT is_nullable FROM information_schema.columns
                 WHERE table_name = ? AND column_name = 'section_id'",
                [$tbl]
            );
            if ($row && $row->is_nullable === 'NO') {
                DB::statement("ALTER TABLE {$tbl} ALTER COLUMN section_id DROP NOT NULL");
            }
        }
    }

    public function down(): void
    {
        // لا نُعيد NOT NULL حفاظاً على البيانات القائمة التي قد تحوي null.
    }
};
