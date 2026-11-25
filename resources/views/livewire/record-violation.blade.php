<div class="card shadow-sm" dir="rtl">
    <div class="card-header bg-white">
        <h5 class="mb-0 text-danger"><i class="fas fa-exclamation-triangle"></i> تسجيل مخالفة سلوكية</h5>
    </div>
    <div class="card-body">
        @if(!$selected_student_id)
        <label class="form-label small fw-bold">ابحث عن الطالب بالاسم أو البريد</label>
        <input type="text" wire:model.debounce.300ms="search" class="form-control" placeholder="بحث فوري..." autofocus>
        @if($search)
        <ul class="list-group mt-2">
            @forelse($students as $s)
            <li class="list-group-item list-group-item-action d-flex justify-content-between" wire:click="selectStudent({{ $s->id }})" style="cursor:pointer">
                <span>{{ $s->name }}</span>
                <small class="text-muted">{{ $s->email }}</small>
            </li>
            @empty
            <li class="list-group-item text-muted text-center">لا نتائج — جرّب اسماً آخر.</li>
            @endforelse
        </ul>
        @endif
        @endif

        @if($showForm)
        <form wire:submit.prevent="save">
            <div class="alert alert-light small">الطالب المختار: <strong>{{ \App\Models\Student::find($selected_student_id)?->name }}</strong></div>
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label small">نوع المخالفة *</label>
                    <select wire:model="violation_type_id" class="form-select form-select-sm">
                        <option value="">— اختر —</option>
                        @foreach($types as $t)
                        <option value="{{ $t->id }}">{{ $t->name_ar }} ({{ ['low'=>'منخفض','medium'=>'متوسط','high'=>'عالٍ'][$t->severity] }})</option>
                        @endforeach
                    </select></div>
                <div class="col-md-3"><label class="form-label small">الخطورة</label>
                    <select wire:model="severity" class="form-select form-select-sm"><option value="">افتراضي</option><option value="low">منخفض</option><option value="medium">متوسط</option><option value="high">عالٍ</option></select></div>
                <div class="col-md-3"><label class="form-label small">النقاط</label><input wire:model="points" type="number" min="1" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">الإجراء المتخذ</label><input wire:model="action_taken_ar" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">تاريخ الوقوع *</label><input wire:model="occurred_on" type="date" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small">ملاحظات</label><textarea wire:model="note" class="form-control form-control-sm" rows="2"></textarea></div>
            </div>
            @error('violation_type_id')<div class="text-danger small">{{ $message }}</div>@enderror
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-save"></i> تسجيل المخالفة</button>
                <button class="btn btn-secondary btn-sm" wire:click="$set('showForm', false); $set('selected_student_id', null)" type="button">إلغاء</button>
            </div>
        </form>
        @endif
    </div>
</div>
