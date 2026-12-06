<?php

namespace App\Livewire;

use App\Models\Tenant;
use App\Services\Curriculum\ApplyCurriculumTemplateToSchool;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Feature 14 — إعادة تطبيق القالب (super_admin فقط): تضيف الناقص، لا تحذف/تستبدل،
 * لا تلمس درجات أو إسناد. تُنتج تقريراً بما أُضيف/تُخطّي (قبل→بعد ضمنياً عبر created/skipped).
 */
class ApplyTemplate extends Component
{
    public ?int $schoolId = null;
    public ?array $report = null;

    public function render()
    {
        // المدير المركزي فقط (role:super_admin على المسار) — قائمة كل المدارس.
        $schools = Tenant::withoutGlobalScope('tenant')->orderBy('name')->get();
        return view('livewire.curriculum.apply-template', compact('schools'))
            ->layout('layouts.app');
    }

    public function run(ApplyCurriculumTemplateToSchool $applier): void
    {
        $this->validate(['schoolId' => 'required|integer']);
        $school = Tenant::withoutGlobalScope('tenant')->findOrFail($this->schoolId);
        $this->report = DB::transaction(fn () => $applier->apply($school));
        session()->flash('msg', 'تمت إعادة تطبيق القالب بنجاح. راجع التقرير.');
    }
}
