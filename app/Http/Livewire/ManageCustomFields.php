<?php

namespace App\Http\Livewire;

use App\Models\CustomField;
use Livewire\Component;

/**
 * Feature 5 — إدارة الحقول المخصصة + إعادة الترتيب (سحب وإفلات أو أزرار لأعلى/أسفل).
 * سهل: ترتيب فوري. مرن: أنواع متعددة + خيارات select من الواجهة.
 */
class ManageCustomFields extends Component
{
    public $applies_to = 'student';
    public $label_ar = '';
    public $key = '';
    public $type = 'text';
    public $options_text = '';   // خيارات select، سطر لكل خيار
    public $is_required = false;
    public $is_active = true;
    public $edit_id = null;
    public $showForm = false;

    protected $rules = [
        'applies_to' => 'required|string|max:40',
        'label_ar'   => 'required|string|max:120',
        'key'        => 'required|string|max:64',
        'type'       => 'required|in:text,number,date,select',
        'is_required'=> 'boolean',
        'is_active'  => 'boolean',
    ];

    public function render()
    {
        $fields = CustomField::where('applies_to', $this->applies_to)->orderBy('sort_order')->get();
        return view('livewire.manage-custom-fields', compact('fields'));
    }

    public function save(): void
    {
        $this->authorize('create', CustomField::class);
        $this->validate();
        $options = $this->type === 'select'
            ? array_values(array_filter(explode("\n", trim($this->options_text)), fn($l) => $l !== ''))
            : null;
        CustomField::updateOrCreate(['id' => $this->edit_id], [
            'applies_to' => $this->applies_to, 'label_ar' => $this->label_ar, 'key' => $this->key,
            'type' => $this->type, 'options' => $options,
            'is_required' => (bool) $this->is_required, 'is_active' => (bool) $this->is_active,
            'sort_order' => CustomField::where('applies_to', $this->applies_to)->max('sort_order') + 1,
        ]);
        $this->resetForm();
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حفظ الحقل المخصص']);
    }

    public function edit($id): void
    {
        $f = CustomField::findOrFail($id);
        $this->fill((array) $f->only(['applies_to','label_ar','key','type','is_required','is_active']));
        $this->options_text = $f->options ? implode("\n", $f->options) : '';
        $this->edit_id = $f->id;
        $this->showForm = true;
    }

    public function delete($id): void
    {
        $this->authorize('delete', CustomField::findOrFail($id));
        CustomField::destroy($id);
        $this->dispatchBrowserEvent('toastr', ['type' => 'success', 'message' => 'تم حذف الحقل']);
    }

    /** ترتيب: تحريك لأعلى/أسفل (fallback للسحب) */
    public function moveUp($id): void { $this->authorize('reorder', CustomField::class); $this->move($id, -1); }
    public function moveDown($id): void { $this->authorize('reorder', CustomField::class); $this->move($id, 1); }

    private function move(int $id, int $dir): void
    {
        $fields = CustomField::where('applies_to', $this->applies_to)->orderBy('sort_order')->get();
        $idx = $fields->search(fn($f) => $f->id === $id);
        $swap = $idx + $dir;
        if ($swap < 0 || $swap >= $fields->count()) { return; }
        $a = $fields[$idx]; $b = $fields[$swap];
        $tmp = $a->sort_order; $a->sort_order = $b->sort_order; $b->sort_order = $tmp;
        $a->save(); $b->save();
    }

    public function resetForm(): void
    {
        $this->reset(['label_ar','key','type','options_text','is_required','is_active','edit_id','showForm']);
    }
}
