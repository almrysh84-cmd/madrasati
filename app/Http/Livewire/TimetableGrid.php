<?php

namespace App\Http\Livewire;

use App\Models\Period;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Services\TimetableService;
use Livewire\Component;

/**
 * Feature 3 — شبكة جدول الحصص (أيام × فترات).
 *
 * سهل: إسناد بالنقر على الخلية (مع fallback لـ drag&drop عبر data attributes).
 * سريع: التحقق من التعارض لحظي عبر TimetableService::checkConflicts قبل الحفظ.
 */
class TimetableGrid extends Component
{
    public $section_id = null;
    public $academic_year = '';
    public $grid = [];
    public $periods = [];
    public $days = TimetableService::DAYS;

    // نموذج إسناد خلية
    public $assign_day = null;
    public $assign_period_id = null;
    public $subject_id = null;
    public $teacher_id = null;
    public $room = '';
    public $double_length = 1;
    public $showAssign = false;
    public $conflicts = [];

    protected $rules = [
        'subject_id'    => 'required|integer',
        'teacher_id'    => 'required|integer',
        'section_id'    => 'required|integer',
        'room'          => 'nullable|string|max:60',
        'double_length' => 'nullable|integer|in:1,2',
    ];

    public function mount(): void
    {
        $this->periods = Period::orderBy('number')->get();
    }

    public function render()
    {
        $grid = [];
        if ($this->section_id) {
            $svc = app(TimetableService::class);
            $grid = $svc->gridForSection((int) $this->section_id, $this->academicYear());
        }
        $this->grid = $grid;
        $subjects = Subject::limit(50)->get();
        $teachers = Teacher::limit(50)->get();
        return view('livewire.timetable-grid', compact('grid', 'subjects', 'teachers'));
    }

    private function academicYear(): ?string
    {
        return $this->academic_year ?: (date('Y') . '/' . (date('Y') + 1));
    }

    /** فتح نافذة إسناد لخلية (يوم، فترة) */
    public function openCell(string $day, int $periodId): void
    {
        $this->authorize('create', Timetable::class);
        $this->assign_day = $day;
        $this->assign_period_id = $periodId;
        $this->subject_id = $this->teacher_id = null;
        $this->room = '';
        $this->double_length = 1;
        $this->conflicts = [];
        $this->showAssign = true;
    }

    /** تحقق لحظي من التعارض قبل الحفظ */
    public function checkNow(TimetableService $svc): void
    {
        if (!$this->teacher_id) { $this->conflicts = []; return; }
        $r = $svc->checkConflicts([
            'day' => $this->assign_day, 'period_id' => $this->assign_period_id,
            'teacher_id' => $this->teacher_id, 'subject_id' => $this->subject_id,
            'room' => $this->room, 'section_id' => $this->section_id,
        ]);
        $this->conflicts = $r['conflicts'];
    }

    public function saveSlot(TimetableService $svc): void
    {
        $this->authorize('create', Timetable::class);
        $this->validate();
        [$ok, $tt, $conflicts] = $svc->assign([
            'Grade_id' => null, 'Classroom_id' => null,
            'section_id' => $this->section_id, 'period_id' => $this->assign_period_id,
            'subject_id' => $this->subject_id, 'teacher_id' => $this->teacher_id,
            'day' => $this->assign_day, 'room' => $this->room ?: null,
            'double_length' => $this->double_length, 'academic_year' => $this->academicYear(),
        ]);
        if (!$ok) {
            $this->conflicts = $conflicts;
            $this->dispatchBrowserEvent('toastr', ['type' => 'error', 'message' => 'تعذّر الإسناد: تعارض']);
            return;
        }
        $this->showAssign = false;
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم إسناد الحصة']);
    }

    public function removeSlot(int $id): void
    {
        $this->authorize('delete', Timetable::findOrFail($id));
        Timetable::destroy($id);
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حذف الحصة']);
    }
}
