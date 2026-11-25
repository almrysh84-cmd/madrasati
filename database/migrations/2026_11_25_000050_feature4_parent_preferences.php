<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 4 — بوابة ولي الأمر: تفضيلات الإشعارات لكل ولي أمر.
 * يحدّد ولي الأمر أنواع الإشعارات التي يرغب استلامها (fee/grade/violation/attendance/payment).
 * الجداول الأصلية my__parents و parent auth موجودة مسبقاً.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('parent_notification_preferences')) {
            Schema::create('parent_notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->boolean('notify_fee')->default(true);
                $table->boolean('notify_grade')->default(true);
                $table->boolean('notify_violation')->default(true);
                $table->boolean('notify_attendance')->default(true);
                $table->boolean('notify_payment')->default(true);
                $table->timestamps();
                $table->unique('parent_id', 'pnp_parent_unique');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('parent_notification_preferences');
    }
};
