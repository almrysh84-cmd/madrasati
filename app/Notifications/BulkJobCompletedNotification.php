<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Feature 6/7 — إشعار اكتمال مهمة جماعية (PDF/تقرير/استيراد).
 */
class BulkJobCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(public string $jobName, public int $count, public string $file) {}

    public function via($notifiable): array { return ['database']; }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'اكتملت: ' . $this->jobName,
            'body'  => "تمت معالجة {$this->count} عنصراً. الملف جاهز للتنزيل.",
            'type'  => 'job',
            'file'  => $this->file,
        ];
    }
}
