<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * يضيف عمود permissions (JSON) على جدول users لتخزين صلاحيات كل مدير/مستخدم
 * بشكل دقيق (قائمة مفاتيح الصلاحيات المفعّلة). super_admin يتجاوز الفحص دائماً.
 * null = صلاحيات كاملة (توافق الحسابات الحالية).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'permissions')) {
                $table->dropColumn('permissions');
            }
        });
    }
};
