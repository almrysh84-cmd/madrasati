<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يضيف على جدول subjects:
 *  - is_active (boolean default true): تفعيل/تعطيل المادة (المعطّلة لا تظهر في الإسناد أو الرصد).
 *  - section_id (nullable FK→sections): لربط المادة بقسم محدد (علمي/أدبي) في المرحلة الثانوية.
 *
 * يتماشى مع مواصفات المنهج: "المواد غير المفعّلة لا تظهر" + "الثانوية تتطلب تحديد القسم".
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (!Schema::hasColumn('subjects', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('term');
            }
            if (!Schema::hasColumn('subjects', 'section_id')) {
                $table->unsignedBigInteger('section_id')->nullable()->after('classroom_id');
                $table->foreign('section_id')->references('id')->on('sections')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (Schema::hasColumn('subjects', 'section_id')) {
                $table->dropForeign(['section_id']);
                $table->dropColumn('section_id');
            }
            if (Schema::hasColumn('subjects', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
