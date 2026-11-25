<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Feature 8 — تفضيلات إشعارات لكل مستخدم (notifiable polymorphic).
 */
class NotificationPreference extends Model
{
    protected $table = 'notification_preferences';

    protected $fillable = [
        'notifiable_type', 'notifiable_id',
        'channel_database', 'channel_broadcast',
        'type_fee', 'type_grade', 'type_violation', 'type_attendance', 'type_payment', 'type_announcement',
    ];

    protected $casts = [
        'channel_database' => 'boolean', 'channel_broadcast' => 'boolean',
        'type_fee' => 'boolean', 'type_grade' => 'boolean', 'type_violation' => 'boolean',
        'type_attendance' => 'boolean', 'type_payment' => 'boolean', 'type_announcement' => 'boolean',
    ];

    public static function for($notifiable): self
    {
        return static::firstOrCreate([
            'notifiable_type' => $notifiable::class,
            'notifiable_id' => $notifiable->id,
        ]);
    }

    /** هل يريد المستخدم استلام نوع إشعار معيّن؟ */
    public function wantsType(string $type): bool
    {
        $col = 'type_' . $type;
        return (bool) ($this->$col ?? true);
    }
}
