<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * إصلاح قيد uniqueness على grades.Name — كان فريداً على Name وحدها (بدون tenant_id)،
 * ما يمنع تكرار أسماء المراحل (ابتدائي/إعدادي/ثانوي) بين المدارس. نستبدله بقيد
 * مركّب (tenant_id, Name) ليسمح لكل مدرسة بأن يكون لها نفس أسماء المراحل.
 *
 * آمن: لا يحذف بيانات، فقط يُسقط القيد القديم ويُضيف الجديد.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('grades')) {
            // إسقاط القيد الفريد القديم (Name وحدها) إن وُجد. هو constraint (لا index)
            // لذا نُسقطه عبر ALTER TABLE DROP CONSTRAINT.
            $exists = DB::table('pg_indexes')
                ->where('tablename', 'grades')
                ->where('indexname', 'grades_name_unique')
                ->exists();
            if ($exists) {
                DB::statement('ALTER TABLE grades DROP CONSTRAINT IF EXISTS grades_name_unique');
            }
            // إضافة القيد المركّب (tenant_id, Name) إن لم يوجد.
            $hasComposite = DB::table('pg_indexes')
                ->where('tablename', 'grades')
                ->where('indexname', 'grades_tenant_name_unique')
                ->exists();
            if (!$hasComposite) {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS grades_tenant_name_unique ON grades (tenant_id, "Name")');
            }
        }
        // subjects.classroom_id و teacher_id كانا NOT NULL — نجعلهما nullable
        // ليصحّ إنشاء مادة مرتبطة بمرحلة (grade) قبل تعيين صف/معلم.
        if (Schema::hasTable('subjects')) {
            if (Schema::hasColumn('subjects', 'classroom_id')) {
                DB::statement('ALTER TABLE subjects ALTER COLUMN classroom_id DROP NOT NULL');
            }
            if (Schema::hasColumn('subjects', 'teacher_id')) {
                DB::statement('ALTER TABLE subjects ALTER COLUMN teacher_id DROP NOT NULL');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('grades')) {
            DB::statement('DROP INDEX IF EXISTS grades_tenant_name_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS grades_name_unique ON grades ("Name")');
        }
    }
};
