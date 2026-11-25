<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Violation;

/**
 * Feature 2 — إشعار ولي الأمر التلقائي عند مخالفة عالية الخطورة (severity=high).
 */
class ParentViolationNotification extends Notification
{
    use Queueable;

    public function __construct(public Violation $violation) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $v = $this->violation;
        return [
            'title' => 'تنبيه: مخالفة سلوكية عالية الخطورة',
            'body'  => "سُجِّلت مخالفة لابنك/ابنتك ({$v->type?->name_ar}) بتاريخ {$v->occurred_on->format('Y-m-d')}. الإجراء: {$v->action_taken_ar}.",
            'type'  => 'violation',
            'student_id' => $v->student_id,
            'url'   => route('parent.violations', [], false),
        ];
    }
}
