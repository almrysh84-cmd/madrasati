<?php

namespace Tests\Feature;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\BulkJobCompletedNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Feature 8 — اختبارات الإشعارات (تفضيلات + تخزين + تصفية).
 */
class NotificationsTest extends TestCase
{
    public function test_preferences_default_and_wants_type(): void
    {
        $user = User::factory()->make(['id' => PHP_INT_MAX]);
        // استخدم user موجود إن أمكن، وإلا أنشئ صفّاً وهمياً عبر firstOrCreate
        $u = User::firstOrCreate(['email' => 'notif_test_' . uniqid() . '@madrasati.app'], ['name' => 'تجربة', 'password' => bcrypt('x')]);
        $pref = NotificationPreference::for($u);
        $this->assertTrue($pref->type_fee);
        $this->assertTrue($pref->wantsType('fee'));
        $pref->update(['type_announcement' => false]);
        $this->assertFalse($pref->fresh()->wantsType('announcement'));
    }

    public function test_database_notification_stored_for_user(): void
    {
        $u = User::firstOrCreate(['email' => 'notif_db_' . uniqid() . '@madrasati.app'], ['name' => 'تجربة DB', 'password' => bcrypt('x')]);
        $u->notify(new BulkJobCompletedNotification('مهمة اختبار', 5, 'reports/test.zip'));
        $this->assertSame(1, $u->notifications()->count());
        $this->assertSame('مهمة اختبار', $u->notifications()->first()->data['title']);
    }
}
