<?php

namespace App\Http\Livewire;

use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Period;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Services\TimetableService;
use Livewire\Component;

/**
 * Feature 3 — شبكة جدول الحصص (أيام × فترات) — صلاحية المدير.
 *
 * سهل: إسناد بالنقر على الخلية. مرن: اختيار المرحلة → الصف → الشعبة.
 * قواعد اليوم: الأحد→الأربعاء 6 حصص، الخميس 5 حصص، الجمعة والسبت إجازة.
 * عند كل تعديل يصل إشعار لطلاب الشعبة ومعلميها (مع كتم مؤقت).
 */
class TimetableGrid extends Component
{
    public $grade_id = null;
    public $classroom_id = null;
    public $section_id = null;
    public $academic_year = '';
    public $grid = [];
    public $periods = [];
    public $days = TimetableService::DAYS;

    /** رقم آخر حصة تعليمية مسموح لكل يوم (الخميس: 5) */
    public $maxTeachingByDay = [];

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
        $this->computeMaxTeaching();
    }

    /** رقم الحصة التعليمية الأخيرة المسموحة لكل يوم (الخميس 5، الباقي 6) */
    private function computeMaxTeaching(): void
    {
        $teaching = $this->periods->where('is_break', false)->sortBy('number')->values();
        $sixth = $teaching->get(min(TimetableService::MAX_PERIODS, $teaching->count()) - 1);
        $fifth = $teaching->get(min(TimetableService::SHORT_DAY_MAX, $teaching->count()) - 1);
        foreach (TimetableService::DAYS as $d) {
            $this->maxTeachingByDay[$d] = ($d === TimetableService::SHORT_DAY)
                ? ($fifth->number ?? 99)
                : ($sixth->number ?? 99);
        }
    }

    public function updatedGradeId(): void
    {
        $this->classroom_id = null;
        $this->section_id = null;
        $this->grid = [];
    }

    public function updatedClassroomId(): void
    {
        $this->section_id = null;
        $this->grid = [];
    }

    public function render()
    {
        $grades = Grade::orderBy('id')->get();
        $classrooms = $this->grade_id
            ? Classroom::where('Grade_id', $this->grade_id)->orderBy('id')->get()
            : collect();
        $sections = $this->classroom_id
            ? Section::where('Class_id', $this->classroom_id)->where('Grade_id', $this->grade_id)->orderBy('id')->get()
            : collect();

        $grid = [];
        if ($this->section_id) {
            $svc = app(TimetableService::class);
            $grid = $svc->gridForSection((int) $this->section_id, $this->academicYear());
        }
        $this->grid = $grid;
        $subjects = Subject::limit(50)->get();
        $teachers = Teacher::limit(50)->get();
        return view('livewire.timetable-grid', compact('grid', 'subjects', 'teachers', 'grades', 'classrooms', 'sections'));
    }

    private function academicYear(): ?string
    {
        return $this->academic_year ?: (date('Y') . '/' . (date('Y') + 1));
    }

    /** فتح نافذة إسناد لخلية (يوم، فترة) */
    public function openCell(string $day, int $periodId): void
    {
        $this->authorize('create', Timetable::class);

        $period = Period::find($periodId);
        if ($period && $period->is_break) {
            $this->dispatchBrowserEvent('toastr', ['type' => 'warning', 'message' => 'لا يمكن إسناد حصة في فترة الاستراحة']);
            return;
        }
        $max = $this->maxTeachingByDay[$day] ?? 99;
        if ($period && $period->number > $max) {
            $this->dispatchBrowserEvent('toastr', ['type' => 'warning', 'message' => "عدد الحصص في {$day} محدود — لا يمكن إسناد هذه الفترة"]);
            return;
        }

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
            'Grade_id' => $this->grade_id, 'Classroom_id' => $this->classroom_id,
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
        // إشعار الطلاب والمعلمين (مع كتم مؤقت لتفادي التكرار أثناء البناء)
        $notified = $svc->notifySectionUpdate((int) $this->section_id, 'updated');
        if ($notified > 0) {
            $this->dispatchBrowserEvent('toastr', ['type' => 'info', 'message' => "وصل إشعار الجدول إلى {$notified} طالباً ومعلماً"]);
        }
    }

    public function removeSlot(int $id, TimetableService $svc): void
    {
        $tt = Timetable::findOrFail($id);
        $this->authorize('delete', $tt);
        $sectionId = (int) $tt->section_id;
        $tt->delete();
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حذف الحصة']);
        $notified = $svc->notifySectionUpdate($sectionId, 'deleted');
        if ($notified > 0) {
            $this->dispatchBrowserEvent('toastr', ['type' => 'info', 'message' => "وصل إشعار التعديل إلى {$notified} طالباً ومعلماً"]);
        }
    }

    /** زر النشر اليدوي: إشعار الجميع الآن (يتجاوز الكتم) */
    public function notifyAll(TimetableService $svc): void
    {
        $this->authorize('create', Timetable::class);
        if (!$this->section_id) {
            $this->dispatchBrowserEvent('toastr', ['type' => 'warning', 'message' => 'اختر الشعبة أولاً']);
            return;
        }
        $notified = $svc->notifySectionUpdate((int) $this->section_id, 'updated', true);
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => "تم إرسال إشعار الجدول إلى {$notified} طالباً ومعلماً"]);
    }
}
