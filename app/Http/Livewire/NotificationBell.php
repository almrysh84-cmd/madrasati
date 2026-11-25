<?php

namespace App\Http\Livewire;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Feature 8 — أيقونة الجرس + عداد + قائمة منسدلة.
 *
 * سريع: polling ذكي كل 30 ثانية (ليس كل ثانية) لتجنّب الحمل.
 * سهل: تعليم كمقروء بنقرة واحدة.
 */
class NotificationBell extends Component
{
    public $unreadCount = 0;
    public $latest = [];
    protected $listeners = ['notificationReceived' => '$refresh'];

    public function mount(): void { $this->refreshData(); }

    public function refreshData(): void
    {
        $user = $this->currentNotifiable();
        if (!$user) { return; }
        $this->unreadCount = $user->unreadNotifications()->count();
        $this->latest = $user->notifications()->limit(8)->get()->map(fn($n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? 'إشعار',
            'body' => $n->data['body'] ?? '',
            'type' => $n->data['type'] ?? 'general',
            'read' => (bool) $n->read_at,
            'created' => $n->created_at?->diffForHumans(),
        ])->toArray();
    }

    /** تعليم إشعار كمقروء بنقرة واحدة */
    public function markRead(string $id): void
    {
        $user = $this->currentNotifiable();
        $n = $user?->notifications()->where('id', $id)->first();
        $n?->markAsRead();
        $this->refreshData();
        $this->dispatchBrowserEvent('toastr', ['type' => 'info', 'message' => 'تم تعليم الإشعار كمقروء']);
    }

    public function markAllRead(): void
    {
        $this->currentNotifiable()?->unreadNotifications->each->markAsRead();
        $this->refreshData();
    }

    private function currentNotifiable()
    {
        foreach (['web' => \App\Models\User::class, 'teacher' => \App\Models\Teacher::class,
                  'student' => \App\Models\Student::class, 'parent' => \App\Models\My_Parent::class] as $guard => $_) {
            if (Auth::guard($guard)->check()) { return Auth::guard($guard)->user(); }
        }
        return null;
    }

    public function render()
    {
        // polling ذكي كل 30 ثانية (Feature 13)
        return view('livewire.notification-bell');
    }
}
