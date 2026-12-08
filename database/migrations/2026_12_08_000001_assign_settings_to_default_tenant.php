<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * يضبط tenant_id للصفوف المرجعية الشاملة (settings) التي كانت NULL إلى المدرسة
 * الافتراضية (tenant_id=1)، كي يصبح كل صف إعدادات مرتبطاً بمدرسته.
 * يحلّ تسريب الإعدادات بين المدارس (Setting::all() كان يجلب كل المدارس).
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('settings')->whereNull('tenant_id')->update(['tenant_id' => 1]);
    }

    public function down(): void
    {
        // لا استعادة آمنة.
    }
};
