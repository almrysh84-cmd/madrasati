<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * homeworks.section_id nullable — الواجب يستهدف صف+فصل (وليس قسماً محدداً)،
 * فبعض الصفوف ليس لها أقسام أصلاً. هذا يمنع خطأ Not-null violation عند الحفظ.
 */
return new class extends Migration {
    public function up()
    {
        if (Schema::hasTable('homeworks') && Schema::hasColumn('homeworks', 'section_id')) {
            DB::statement('ALTER TABLE homeworks ALTER COLUMN section_id DROP NOT NULL');
        }
    }

    public function down()
    {
        // نُبقي nullable للحفاظ على البيانات (لا تراجع)
    }
};
