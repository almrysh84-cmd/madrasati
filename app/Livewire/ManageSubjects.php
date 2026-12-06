<?php

namespace App\Livewire;

use App\Models\CurriculumSubject;
use Livewire\Component;

/**
 * Feature 14 — دليل المواد: تفعيل/تعطيل، إضافة مادة مخصصة.
 */
class ManageSubjects extends Component
{
    public string $name = '';
    public string $code = '';
    public bool $showInactive = false;

    protected $rules = [
        'name' => 'required|string|max:80',
        'code' => 'nullable|string|max:40',
    ];

    public function render()
    {
        $q = CurriculumSubject::query()->orderBy('name');
        if (! $this->showInactive) {
            $q->where('is_active', true);
        }
        return view('livewire.curriculum.manage-subjects', ['subjects' => $q->get()])
            ->layout('layouts.app');
    }

    public function add(): void
    {
        $this->validate();
        $code = $this->code !== '' ? $this->code : 'custom-' . substr(md5($this->name), 0, 8);
        CurriculumSubject::create(['name' => $this->name, 'code' => $code, 'is_active' => true]);
        $this->reset(['name','code']);
        session()->flash('msg', 'تمت إضافة المادة.');
    }

    public function toggle(int $id): void
    {
        $s = CurriculumSubject::findOrFail($id);
        $s->update(['is_active' => ! $s->is_active]);
    }
}
