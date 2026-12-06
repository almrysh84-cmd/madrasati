<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Services\TenantContext;
use Livewire\Component;

/**
 * Feature 14 — إدارة الأعوام الدراسية (إنشاء/تعديل/إغلاق) ضمن سياق المدرسة.
 */
class ManageAcademicYears extends Component
{
    public string $name = '';
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?int $editId = null;

    protected $rules = [
        'name'      => 'required|string|max:16',
        'startDate' => 'nullable|date',
        'endDate'   => 'nullable|date|after_or_equal:startDate',
    ];

    public function render()
    {
        $years = AcademicYear::orderByDesc('id')->get();
        return view('livewire.curriculum.manage-academic-years', compact('years'))
            ->layout('layouts.app');
    }

    public function save(): void
    {
        $this->validate();
        $data = [
            'name'       => $this->name,
            'start_date' => $this->startDate ?: now()->startOfYear()->toDateString(),
            'end_date'   => $this->endDate ?: now()->startOfYear()->copy()->addMonths(9)->toDateString(),
            'is_active'  => true,
            'is_closed'  => false,
        ];
        if ($this->editId) {
            $y = AcademicYear::findOrFail($this->editId);
            $y->update($data);
            $this->reset(['name','startDate','endDate','editId']);
            session()->flash('msg', 'تم تحديث العام الدراسي.');
        } else {
            AcademicYear::create($data + ['is_current' => false]);
            $this->reset(['name','startDate','endDate']);
            session()->flash('msg', 'تم إنشاء العام الدراسي.');
        }
    }

    public function edit(int $id): void
    {
        $y = AcademicYear::findOrFail($id);
        $this->editId = $y->id;
        $this->name = $y->name;
        $this->startDate = $y->start_date?->toDateString();
        $this->endDate = $y->end_date?->toDateString();
    }

    public function toggleCurrent(int $id): void
    {
        $y = AcademicYear::findOrFail($id);
        $y->markCurrent();
        session()->flash('msg', 'تم تعيين العام كحالي.');
    }

    public function toggleClosed(int $id): void
    {
        $y = AcademicYear::findOrFail($id);
        $y->update(['is_closed' => ! $y->is_closed, 'is_active' => $y->is_closed]);
        session()->flash('msg', $y->is_closed ? 'تم إغلاق العام.' : 'تم إعادة فتح العام.');
    }

    public function cancel(): void
    {
        $this->reset(['name','startDate','endDate','editId']);
    }
}
