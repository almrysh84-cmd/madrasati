<?php

namespace App\Http\Livewire;

use App\Models\FeeType;
use App\Services\FeeAssignmentService;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Feature 1 — إدارة أنواع الرسوم + توليد الاستحقاقات من واجهة واحدة (سهل: نقرة واحدة).
 *
 * يوفّر: قائمة أنواع رسوم مع بحث فوري، CRUD، وزر «توليد الاستحقاقات» لكل نوع
 * يفتح نافذة اختيار الشعبة ثم ينفّذ GenerationService (transaction + chunk).
 */
class ManageFeeTypes extends Component
{
    use WithPagination;

    // حقول النموذج
    public $fee_type_id = null;
    public $name_ar = '';
    public $name_en = '';
    public $code = '';
    public $frequency = 'yearly';
    public $amount = 0;
    public $Grade_id = null;
    public $Classroom_id = null;
    public $is_active = true;
    public $auto_generate = false;

    // بحث + وحدة توليد الاستحقاقات
    public $search = '';
    public $showForm = false;
    public $showGenerateModal = false;
    public $generate_fee_type_id = null;
    public $gen_section_id = null;
    public $gen_classroom_id = null;
    public $gen_grade_id = null;
    public $gen_term = 'first';
    public $gen_month = '';
    public $gen_due_date = '';

    protected $rules = [
        'name_ar'      => 'required|string|max:120',
        'name_en'      => 'nullable|string|max:120',
        'code'         => 'required|string|max:64',
        'frequency'    => 'required|in:one_time,monthly,termly,yearly',
        'amount'       => 'required|numeric|min:0',
        'Grade_id'     => 'nullable|integer',
        'Classroom_id' => 'nullable|integer',
        'is_active'    => 'boolean',
        'auto_generate'=> 'boolean',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $types = FeeType::when($this->search, fn($q) => $q->where('name_ar', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%"))
            ->latest()->paginate(10);
        return view('livewire.manage-fee-types', compact('types'));
    }

    public function save(): void
    {
        $this->authorize('create', FeeType::class);
        $this->validate();
        FeeType::updateOrCreate(['id' => $this->fee_type_id], [
            'name_ar' => $this->name_ar, 'name_en' => $this->name_en, 'code' => $this->code,
            'frequency' => $this->frequency, 'amount' => $this->amount,
            'Grade_id' => $this->Grade_id, 'Classroom_id' => $this->Classroom_id,
            'is_active' => (bool) $this->is_active, 'auto_generate' => (bool) $this->auto_generate,
        ]);
        $this->resetForm();
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حفظ نوع الرسوم بنجاح']);
    }

    public function edit($id): void
    {
        $t = FeeType::findOrFail($id);
        $this->fill((array) $t->only(array_keys($this->rules)));
        $this->fee_type_id = $t->id;
        $this->showForm = true;
    }

    public function delete($id): void
    {
        $this->authorize('delete', FeeType::findOrFail($id));
        FeeType::destroy($id);
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حذف نوع الرسوم']);
    }

    public function openGenerate($id): void
    {
        $this->generate_fee_type_id = $id;
        $this->showGenerateModal = true;
    }

    /** سهل: توليد الاستحقاقات بنقرة واحدة (transaction + chunk) */
    public function generateAssignments(FeeAssignmentService $svc): void
    {
        $this->authorize('generate', FeeType::class);
        $this->validate([
            'gen_grade_id'    => 'nullable|integer',
            'gen_classroom_id'=> 'nullable|integer',
            'gen_section_id'  => 'nullable|integer',
            'gen_term'        => 'nullable|in:first,second,summer',
            'gen_month'       => 'nullable|string|max:7',
            'gen_due_date'    => 'nullable|date',
        ]);
        $res = $svc->generateForSection($this->generate_fee_type_id, [
            'Grade_id' => $this->gen_grade_id,
            'Classroom_id' => $this->gen_classroom_id,
            'section_id' => $this->gen_section_id,
        ], [
            'term' => $this->gen_term,
            'month' => $this->gen_month ?: null,
            'due_date' => $this->gen_due_date ?: null,
        ]);
        $this->showGenerateModal = false;
        $this->dispatchBrowserEvent('toastr',
            ['type' => 'success', 'message' => "تم توليد {$res['created']} استحقاق (تجاوز {$res['skipped']} موجود)"]);
    }

    public function resetForm(): void
    {
        $this->reset(['fee_type_id','name_ar','name_en','code','frequency','amount',
            'Grade_id','Classroom_id','is_active','auto_generate','showForm']);
    }
}
