<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * إشعار تحديث جدول الحصص — يصل لكل الطلاب والمعلمين المعنيين بالشعبة
 * عند إضافة الجدول أو تعديله (صلاحية المدير).
 *
 * ملاحظة: لا نستخدم ShouldQueue لأنه لا يوجد queue worker على Vercel؛
 * الإشعار يُحفظ مباشرة في قاعدة البيانات.
 */
class TimetableUpdatedNotification extends Notification
{
    use Queueable;

    protected $action;
    protected $className;
    protected $isTeacher;

    public function __construct(string $action, string $className, bool $isTeacher = false)
    {
        $this->action = $action;     // created | updated | deleted
        $this->className = $className;
        $this->isTeacher = $isTeacher;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        [$title, $icon] = match ($this->action) {
            'created' => ['تم إضافة جدول الحصص', 'fa-calendar-plus'],
            'deleted' => ['تم تحديث جدول الحصص', 'fa-calendar-minus'],
            default   => ['تم تعديل جدول الحصص', 'fa-calendar-check'],
        };

        $audience = $this->isTeacher ? 'جدول حصص الصفوف التي تُدرّسها' : 'جدول حصص صفّك';

        return [
            'title'   => $title,
            'body'    => "تم {$this->actionText()} {$audience}" . ($this->className ? " ({$this->className})" : '') . '. راجع صفحة جدول الحصص للاطلاع على التفاصيل.',
            'icon'    => $icon,
            'type'    => 'timetable',
            'url'     => $this->isTeacher ? route('teacher.timetable.grid') : route('student.timetable'),
            'class'   => $this->className,
        ];
    }

    private function actionText(): string
    {
        return match ($this->action) {
            'created' => 'إضافة',
            'deleted' => 'حذف حصة من',
            default   => 'تعديل',
        };
    }
}
