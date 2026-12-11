<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature: تتبّع مبرر الغياب والتأخر.
 *
 * يضيف إلى جدول attendances:
 *  - is_late: تأخر (حاضر لكن بعد بداية الحصة)
 *  - excuse_reason: نص المبرر المُقدَّم من ولي الأمر/الطالب
 *  - excuse_status: none/pending/approved/rejected
 *  - excused_by: المستخدم (إدارة) الذي راجع المبرر
 *  - excused_at: وقت المراجعة
 *
 * آمن للبيانات: كل الأعمدة nullable/default، لا يمسح بيانات قائمة.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('attendence_status');
            $table->string('excuse_reason')->nullable()->after('is_late');
            $table->enum('excuse_status', ['none', 'pending', 'approved', 'rejected'])->default('none')->after('excuse_reason');
            $table->foreignId('excused_by')->nullable()->constrained('users')->onDelete('set null')->after('excuse_status');
            $table->timestamp('excused_at')->nullable()->after('excused_by');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['excused_by']);
            $table->dropColumn(['is_late', 'excuse_reason', 'excuse_status', 'excused_by', 'excused_at']);
        });
    }
};
