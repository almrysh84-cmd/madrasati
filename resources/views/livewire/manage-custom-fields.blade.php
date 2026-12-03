<div class="card shadow-sm" dir="rtl">
    <div class="card-header bg-white d-flex justify-content-between">
        <h5 class="mb-0 text-primary"><i class="fas fa-sliders-h"></i> الحقول المخصصة</h5>
        <select wire:model.live="applies_to" class="form-select form-select-sm" style="max-width:160px">
            <option value="student">للطالب</option>
            <option value="teacher">للمعلم</option>
            <option value="my_parent">لولي الأمر</option>
        </select>
    </div>
    <div class="card-body">
        <button class="btn btn-primary btn-sm mb-2" wire:click="$set('showForm', true)"><i class="fas fa-plus"></i> حقل جديد</button>
        @if($showForm)
        <div class="card bg-light mb-2"><div class="card-body"><form wire:submit.prevent="save">
            <div class="row g-2">
                <div class="col-md-4"><label class="form-label small">التسمية (عربي) *</label><input wire:model="label_ar" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">المفتاح *</label><input wire:model="key" class="form-control form-control-sm" placeholder="national_id"></div>
                <div class="col-md-3"><label class="form-label small">النوع</label>
                    <select wire:model="type" class="form-select form-select-sm"><option value="text">نص</option><option value="number">رقم</option><option value="date">تاريخ</option><option value="select">قائمة</option></select></div>
                <div class="col-md-2"><div class="form-check mt-4"><input wire:model="is_required" type="checkbox" class="form-check-input" id="req"><label class="form-check-label small" for="req">إلزامي</label></div></div>
                @if($type==='select')
                <div class="col-12"><label class="form-label small">خيارات (سطر لكل خيار)</label><textarea wire:model="options_text" class="form-control form-control-sm" rows="3"></textarea></div>
                @endif
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-success btn-sm" type="submit"><i class="fas fa-save"></i> حفظ</button>
                <button class="btn btn-secondary btn-sm" wire:click="resetForm" type="button">إلغاء</button>
            </div>
        </form></div></div>
        @endif
        <ul class="list-group">
            @foreach($fields as $f)
            <li class="list-group-item d-flex justify-content-between align-items-center" draggable="true">
                <span><i class="fas fa-grip-vertical text-muted me-2"></i>{{ $f->label_ar }}
                    <code class="small ms-2">{{ $f->key }}</code>
                    <span class="badge bg-secondary small ms-2">{{ ['text'=>'نص','number'=>'رقم','date'=>'تاريخ','select'=>'قائمة'][$f->type] }}</span>
                    @if($f->is_required)<span class="badge bg-danger small">إلزامي</span>@endif
                </span>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary" wire:click="moveUp({{ $f->id }})"><i class="fas fa-arrow-up"></i></button>
                    <button class="btn btn-outline-secondary" wire:click="moveDown({{ $f->id }})"><i class="fas fa-arrow-down"></i></button>
                    <button class="btn btn-outline-primary" wire:click="edit({{ $f->id }})"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-outline-danger" wire:click="delete({{ $f->id }})"><i class="fas fa-trash"></i></button>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
</div>
