<?php

namespace App\Http\Livewire;

use App\Models\ParentNotificationPreference;
use App\Services\ParentPortalService;
use Livewire\Component;

/**
 * Feature 4 — لوحة ولي الأمر الموحدة (موبايل أولاً) + إدارة تفضيلات الإشعارات.
 */
class ParentPortal extends Component
{
    public $children = [];
    public $notify_fee = true;
    public $notify_grade = true;
    public $notify_violation = true;
    public $notify_attendance = true;
    public $notify_payment = true;
    public $saved = false;

    public function mount(): void
    {
        $parent = \Illuminate\Support\Facades\Auth::guard('parent')->user();
        if (!$parent) { return; }
        $svc = app(ParentPortalService::class);
        $this->children = $svc->dashboard($parent->id);
        $pref = ParentNotificationPreference::forParent($parent->id);
        $this->fill((array) $pref->only([
            'notify_fee','notify_grade','notify_violation','notify_attendance','notify_payment',
        ]));
    }

    public function savePreferences(): void
    {
        $parent = \Illuminate\Support\Facades\Auth::guard('parent')->user();
        ParentNotificationPreference::forParent($parent->id)->update([
            'notify_fee' => (bool) $this->notify_fee,
            'notify_grade' => (bool) $this->notify_grade,
            'notify_violation' => (bool) $this->notify_violation,
            'notify_attendance' => (bool) $this->notify_attendance,
            'notify_payment' => (bool) $this->notify_payment,
        ]);
        $this->saved = true;
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حفظ تفضيلات الإشعارات']);
    }

    public function render()
    {
        return view('livewire.parent-portal');
    }
}
