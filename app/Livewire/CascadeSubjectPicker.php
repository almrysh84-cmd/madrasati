<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\CurriculumGrade;
use App\Models\CurriculumTerm;
use App\Models\CurriculumTrack;
use App\Services\Curriculum\CurriculumCascade;
use Livewire\Component;

/**
 * Feature 14 — منتقي المواد المتدرج (Cascade) لإسناد المعلم.
 * التسلسل: العام ← الفصل ← الصف ← (المسار) → المواد النشطة فقط.
 * التحقق من المطابقة على الخادم قبل الحفظ (validateAssignment).
 */
class CascadeSubjectPicker extends Component
{
    public ?int $yearId = null;
    public ?int $termId = null;
    public ?int $gradeId = null;
    public ?int $trackId = null;
    public bool $showInactive = false;
    public ?int $selectedSubjectId = null;

    public function render()
    {
        $years = AcademicYear::orderByDesc('id')->get();
        $terms = $this->yearId ? CurriculumTerm::where('academic_year_id', $this->yearId)->orderBy('order')->get() : collect();
        $grades = CurriculumGrade::orderBy('order')->get();
        $tracks = $this->gradeId ? CurriculumTrack::where('grade_id', $this->gradeId)->get() : collect();

        $subjects = collect();
        if ($this->yearId && $this->termId && $this->gradeId) {
            $subjects = app(CurriculumCascade::class)->subjectsFor(
                tenantId: app(\App\Services\TenantContext::class)->id() ?? 0,
                yearId: $this->yearId,
                termId: $this->termId,
                gradeId: $this->gradeId,
                trackId: $this->trackId,
                includeInactive: $this->showInactive,
            );
        }

        return view('livewire.curriculum.cascade-subject-picker', compact(
            'years','terms','grades','tracks','subjects'
        ))->layout('layouts.app');
    }

    /** محاكاة حفظ إسناد معلم: تحقق خادمي صارم. */
    public function saveAssignment(CurriculumCascade $cascade): void
    {
        if (! $this->selectedSubjectId) {
            session()->flash('msg', 'اختر مادة أولاً.');
            return;
        }
        $tenantId = app(\App\Services\TenantContext::class)->id();
        $ok = $cascade->validateAssignment(
            tenantId: $tenantId ?? 0,
            yearId: $this->yearId ?? 0,
            termId: $this->termId ?? 0,
            gradeId: $this->gradeId ?? 0,
            trackId: $this->trackId,
            subjectId: $this->selectedSubjectId,
        );
        session()->flash('msg', $ok
            ? 'إسناد صالح: المادة مخصصة لهذا الصف/الفصل.'
            : 'رفض: المادة غير مخصصة لهذا الصف/الفصل (تحقق خادمي).');
    }
}
