<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 8 — الإشعارات الداخلية.
 *  - notifications: جدول Laravel الافتراضي (إن لم يكن موجوداً) للإشعارات المخزَّنة في DB.
 *  - notification_preferences: تفضيلات لكل مستخدم (أي الأنواع يريد استلامها + قناة).
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index('notifiable_id');
            });
        }

        if (!Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->string('notifiable_type', 60);
                $table->unsignedBigInteger('notifiable_id');
                $table->boolean('channel_database')->default(true);
                $table->boolean('channel_broadcast')->default(true);
                $table->boolean('type_fee')->default(true);
                $table->boolean('type_grade')->default(true);
                $table->boolean('type_violation')->default(true);
                $table->boolean('type_attendance')->default(true);
                $table->boolean('type_payment')->default(true);
                $table->boolean('type_announcement')->default(true);
                $table->timestamps();
                $table->unique(['notifiable_type', 'notifiable_id'], 'np_notifiable_unique');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('notification_preferences');
        // لا نحذف notifications لأنها قد تكون مستخدمة من قِبل Laravel core.
    }
};
