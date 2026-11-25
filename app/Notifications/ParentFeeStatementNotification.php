<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Feature 1 — إشعار ولي الأمر بكشف حساب الطالب.
 */
class ParentFeeStatementNotification extends Notification
{
    use Queueable;

    public function __construct(public Student $student, public Collection $assignments) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $total = (float) $this->assignments->sum('amount');
        $paid  = (float) $this->assignments->sum('paid_amount');
        return [
            'title'   => 'كشف حساب الرسوم',
            'body'    => "تم إصدار كشف حساب لابنك/ابنتك {$this->student->name}. الإجمالي {$total}، المدفوع {$paid}.",
            'type'    => 'fee',
            'student_id' => $this->student->id,
            'url'     => route('parent.fees', [], false),
        ];
    }
}
