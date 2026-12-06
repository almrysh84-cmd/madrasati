<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Feature 4 — تفضيلات إشعارات ولي الأمر (أي الأنواع يريد استلامها).
 */
class ParentNotificationPreference extends Model
{
    protected $table = 'parent_notification_preferences';

    protected $fillable = [
        'parent_id', 'notify_fee', 'notify_grade', 'notify_violation',
        'notify_attendance', 'notify_payment',
    ];

    protected $casts = [
        'notify_fee' => 'boolean', 'notify_grade' => 'boolean',
        'notify_violation' => 'boolean', 'notify_attendance' => 'boolean',
        'notify_payment' => 'boolean',
    ];

    /** يعيد التفضيلات أو ينشئها بالقيم الافتراضية إن لم تكن موجودة */
    public static function forParent(int $parentId): self
    {
        return static::firstOrCreate(
            ['parent_id' => $parentId],
            // قيم صريحة كي تكون النسخة في الذاكرة مطابقة لـdefaults الـDB
            // (firstOrCreate لا يُعيد تحميل defaults الـDB بعد الإدراج → null).
            [
                'notify_fee'        => true,
                'notify_grade'      => true,
                'notify_violation'  => true,
                'notify_attendance' => true,
                'notify_payment'    => true,
            ]
        );
    }

    /**
     * هل يريد ولي الأمر استلام نوع إشعار معيّن؟ (يُستشار في via() قبل الإرسال).
     * القناة أحد: notify_fee / notify_grade / notify_violation / notify_attendance / notify_payment.
     */
    public static function enabled(int $parentId, string $channel): bool
    {
        return (bool) (static::forParent($parentId)->{$channel} ?? true);
    }
}
