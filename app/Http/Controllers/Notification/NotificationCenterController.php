<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;

/**
 * Feature 8 — صفحة كل الإشعارات + تصفية بالنوع + تفضيلات لكل مستخدم.
 */
class NotificationCenterController extends Controller
{
    public function __construct()
    {
        // auth.any = alias مخصّص في Kernel.php يقبل أي guard (web/student/teacher/parent).
        // ملاحظة: 'auth:any' (بنقطتين) كان يُحلّ كـguard اسمه 'any' غير معرّف → 500.
        $this->middleware(['auth.any']);
    }

    public function index(Request $request)
    {
        $user = $this->notifiable();
        $type = $request->input('type');
        $query = $user->notifications();
        if ($type) {
            $query = $query->where('data->type', $type);
        }
        $notifications = $query->paginate(20);
        return view('pages.notifications.all', compact('notifications', 'type'));
    }

    public function markRead(Request $request, string $id)
    {
        $user = $this->notifiable();
        $user->notifications()->where('id', $id)->first()?->markAsRead();
        return back();
    }

    public function markAllRead(Request $request)
    {
        $this->notifiable()->unreadNotifications->each->markAsRead();
        return back()->with('status', 'تم تعليم جميع الإشعارات كمقروء');
    }

    public function preferences(Request $request)
    {
        $pref = NotificationPreference::for($this->notifiable());
        return view('pages.notifications.preferences', compact('pref'));
    }

    public function savePreferences(Request $request)
    {
        $data = $request->validate([
            'channel_database' => 'boolean', 'channel_broadcast' => 'boolean',
            'type_fee' => 'boolean', 'type_grade' => 'boolean', 'type_violation' => 'boolean',
            'type_attendance' => 'boolean', 'type_payment' => 'boolean', 'type_announcement' => 'boolean',
        ]);
        NotificationPreference::for($this->notifiable())->update(array_map(fn($v) => (bool) $v, $data));
        return back()->with('status', 'تم حفظ تفضيلات الإشعارات');
    }

    private function notifiable()
    {
        foreach (['web','teacher','student','parent'] as $g) {
            if (auth($g)->check()) { return auth($g)->user(); }
        }
        abort(403);
    }
}
