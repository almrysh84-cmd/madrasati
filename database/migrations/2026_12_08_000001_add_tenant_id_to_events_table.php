<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إضافة tenant_id لجدول events لعزل أحداث التقويم بين المدارس.
 * كان الجدول بلا tenant_id → كل مدرسة ترى أحداث المدارس الأخرى (تسريب).
 * BelongsToTenant trait يفلتر القراءات ويضبط tenant_id عند الإنشاء تلقائياً.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
