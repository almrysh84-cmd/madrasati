<?php

namespace App\Livewire;

use App\Models\AcademicYear;
use App\Models\CurriculumComponent;
use App\Models\CurriculumGrade;
use App\Models\CurriculumItem;
use App\Models\CurriculumSubject;
use App\Models\CurriculumTerm;
use App\Models\CurriculumTrack;
use App\Services\Curriculum\CurriculumCascade;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Feature 14 — الشاشة الرئيسية لتخصيص المواد المقررة (curriculum_items).
 * فلترة متدرجة: العام ← الفصل ← الصف ← المسار → بنود المنهج.
 * إجراءات: toggle نشط، تحويل المادة إلى multi + إضافة مكونات بأسماء ودرجات عليا.
 */
class ManageCurriculumItems extends Component
{
    public ?int $yearId = null;
    public ?int $termId = null;
    public ?int $gradeId = null;
    public ?int $trackId = null;
    public bool $showInactive = false;

    // إضافة مادة مقررة جديدة
    public ?int $newSubjectId = null;

    // إدارة المكونات
    public ?int $componentItemId = null;
    public array $componentRows = [['name' => '', 'max' => 50]];

    protected $rules = [
        'newSubjectId' => 'nullable|integer',
        'componentRows.*.name' => 'required|string|max:80',
        'componentRows.*.max'  => 'required|numeric|min:0|max:999',
    ];

    public function mount(): void
    {
        $this->yearId = AcademicYear::where('is_current', true)->value('id')
            ?? AcademicYear::latest('id')->value('id');
        if ($this->yearId) {
            $this->termId = CurriculumTerm::where('academic_year_id', $this->yearId)->where('is_active', true)->value('id')
                ?? CurriculumTerm::where('academic_year_id', $this->yearId)->orderBy('order')->value('id');
        }
    }

    public function render()
    {
        $years = AcademicYear::orderByDesc('id')->get();
        $terms = $this->yearId ? CurriculumTerm::where('academic_year_id', $this->yearId)->orderBy('order')->get() : collect();
        $grades = CurriculumGrade::with('stage')->orderBy('order')->get();
        $tracks = $this->gradeId ? CurriculumTrack::where('grade_id', $this->gradeId)->get() : collect();
        $subjects = CurriculumSubject::orderBy('name')->get();

        $items = collect();
        if ($this->yearId && $this->termId && $this->gradeId) {
            $q = CurriculumItem::with(['subject', 'components'])
                ->where('academic_year_id', $this->yearId)
                ->where('term_id', $this->termId)
                ->where('grade_id', $this->gradeId)
                ->when($this->trackId, fn($q) => $q->where('track_id', $this->trackId))
                ->when(! $this->trackId, fn($q) => $q->whereNull('track_id'));
            if (! $this->showInactive) {
                $q->where('is_active', true);
            }
            $items = $q->get();
        }

        return view('livewire.curriculum.manage-curriculum-items', compact(
            'years','terms','grades','tracks','subjects','items'
        ))->layout('layouts.app');
    }

    public function toggleActive(int $id): void
    {
        $item = CurriculumItem::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
    }

    /** إضافة مادة مقررة للصف/الفصل/العام الحاليين (إن لم توجد). */
    public function addItem(): void
    {
        $this->validate(['newSubjectId' => 'required|integer']);
        if (! $this->yearId || ! $this->termId || ! $this->gradeId || ! $this->newSubjectId) {
            session()->flash('msg', 'اختر العام والفصل والصف والمادة أولاً.');
            return;
        }
        $exists = CurriculumItem::where('academic_year_id', $this->yearId)
            ->where('term_id', $this->termId)
            ->where('grade_id', $this->gradeId)
            ->when($this->trackId, fn($q) => $q->where('track_id', $this->trackId))
            ->when(! $this->trackId, fn($q) => $q->whereNull('track_id'))
            ->where('subject_id', $this->newSubjectId)
            ->exists();
        if ($exists) {
            session()->flash('msg', 'المادة مخصصة مسبقاً لهذا الصف/الفصل.');
            return;
        }
        CurriculumItem::create([
            'academic_year_id' => $this->yearId,
            'term_id' => $this->termId,
            'grade_id' => $this->gradeId,
            'track_id' => $this->trackId,
            'subject_id' => $this->newSubjectId,
            'is_active' => true,
            'components_type' => 'single',
        ]);
        $this->newSubjectId = null;
        session()->flash('msg', 'تمت إضافة المادة المقررة.');
    }

    /** تحويل المادة إلى multi وفتح نموذج المكونات. */
    public function openComponents(int $itemId): void
    {
        $this->componentItemId = $itemId;
        $item = CurriculumItem::with('components')->findOrFail($itemId);
        if ($item->components_type === 'multi' && $item->components->isNotEmpty()) {
            $this->componentRows = $item->components->map(fn($c) => ['name' => $c->name, 'max' => (float) $c->max_score])->toArray();
        }
    }

    public function addComponentRow(): void
    {
        $this->componentRows[] = ['name' => '', 'max' => 50];
    }

    public function removeComponentRow(int $i): void
    {
        unset($this->componentRows[$i]);
        $this->componentRows = array_values($this->componentRows);
    }

    /** حفظ المكونات: لا تُنشأ تلقائياً، تُطلب أسماؤها ودرجاتها العظمى. */
    public function saveComponents(): void
    {
        $this->validate();
        $item = CurriculumItem::findOrFail($this->componentItemId);
        DB::transaction(function () use ($item) {
            $item->update(['components_type' => 'multi']);
            CurriculumComponent::where('curriculum_item_id', $item->id)->delete();
            foreach ($this->componentRows as $i => $row) {
                CurriculumComponent::create([
                    'curriculum_item_id' => $item->id,
                    'name' => $row['name'],
                    'order' => $i + 1,
                    'max_score' => $row['max'],
                ]);
            }
        });
        $this->reset(['componentItemId','componentRows']);
        $this->componentRows = [['name' => '', 'max' => 50]];
        session()->flash('msg', 'تم حفظ مكونات المادة.');
    }

    public function cancelComponents(): void
    {
        $this->reset(['componentItemId','componentRows']);
        $this->componentRows = [['name' => '', 'max' => 50]];
    }
}
