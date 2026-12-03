<?php

namespace App\Http\Livewire;

use App\Models\Student;
use App\Models\ViolationType;
use App\Services\ViolationService;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Feature 2 — تسجيل مخالفة في 3 نقرات من صفحة الطالب.
 *
 * التدفق: بحث فوري عن الطالب بالاسم/الرقم ← اختيار ← اختيار نوع المخالفة ← حفظ.
 * سريع: بحث فوري wire:model.debounce.300ms.
 */
class RecordViolation extends Component
{
    use WithPagination;

    public $search = '';
    public $selected_student_id = null;
    public $violation_type_id = null;
    public $severity = null;
    public $points = null;
    public $action_taken_ar = '';
    public $note = '';
    public $occurred_on = '';
    public $showForm = false;

    protected $rules = [
        'violation_type_id' => 'required|integer',
        'occurred_on'       => 'required|date',
        'severity'          => 'nullable|in:low,medium,high',
        'points'            => 'nullable|integer|min:1',
        'action_taken_ar'   => 'nullable|string|max:255',
        'note'              => 'nullable|string|max:1000',
    ];

    public function updatingSearch(): void { $this->resetPage(); }

    public function render()
    {
        $students = Student::where('name', 'like', "%{$this->search}%")
            ->orWhere('email', 'like', "%{$this->search}%")
            ->select('id', 'name', 'email', 'Grade_id', 'Classroom_id', 'section_id')
            ->limit(15)->get();
        $types = ViolationType::where('is_active', true)->orderBy('severity')->get();
        return view('livewire.record-violation', compact('students', 'types'));
    }

    public function selectStudent($id): void
    {
        $this->selected_student_id = $id;
        $this->showForm = true;
    }

    public function save(ViolationService $svc): void
    {
        $this->authorize('record', ViolationType::class);
        $this->validate();
        $svc->record([
            'violation_type_id' => $this->violation_type_id,
            'student_id'        => $this->selected_student_id,
            'severity'          => $this->severity,
            'points'            => $this->points,
            'action_taken_ar'   => $this->action_taken_ar,
            'note'              => $this->note,
            'occurred_on'       => $this->occurred_on,
            'reported_by'       => auth('web')->id() ?? auth('teacher')->id(),
            'reported_by_type'  => auth('web')->check() ? 'admin' : 'teacher',
        ]);
        $this->reset(['selected_student_id','violation_type_id','severity','points','action_taken_ar','note','occurred_on','showForm','search']);
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم تسجيل المخالفة بنجاح']);
    }
}
