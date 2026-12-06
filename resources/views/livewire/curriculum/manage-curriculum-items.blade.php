<div class="container py-3">
    <h4>المواد المقررة لكل صف/فصل</h4>
    @if(session('msg'))<div class="alert alert-info small">{{ session('msg') }}</div>@endif

    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <label class="small">العام</label>
            <select wire:model="yearId" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="small">الفصل</label>
            <select wire:model="termId" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="small">الصف</label>
            <select wire:model="gradeId" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="small">المسار (إن وجد)</label>
            <select wire:model="trackId" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach($tracks as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" wire:model="showInactive" class="form-check-input" id="ci">
        <label for="ci" class="form-check-label small">إظهار المعطّلة</label>
    </div>

    @if($yearId && $termId && $gradeId)
    <form wire:submit="addItem" class="row g-2 mb-3">
        <div class="col-md-8">
            <select wire:model="newSubjectId" class="form-select form-select-sm">
                <option value="">أضف مادة مقررة…</option>
                @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4"><button class="btn btn-sm btn-primary w-100">إضافة للصف/الفصل</button></div>
    </form>

    <table class="table table-sm">
        <thead><tr><th>المادة</th><th>النوع</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td>{{ $item->subject->name }}</td>
                <td>{{ $item->components_type === 'multi' ? 'متعدد ('.$item->components->count().')' : 'مفرد' }}</td>
                <td>@if($item->is_active)<span class="badge bg-success">نشط</span>@else<span class="badge bg-secondary">معطّل</span>@endif</td>
                <td>
                    <button wire:click="toggleActive({{ $item->id }})" class="btn btn-sm btn-outline-secondary">{{ $item->is_active ? 'تعطيل' : 'تفعيل' }}</button>
                    <button wire:click="openComponents({{ $item->id }})" class="btn btn-sm btn-outline-primary">مكونات</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($items->isEmpty())<div class="text-muted small">لا بنود لهذا الاختيار. أضف مادة أو فعّل القالب.</div>@endif

    @if($componentItemId)
    <div class="card mt-3"><div class="card-body">
        <h6>مكونات المادة (multi)</h6>
        <p class="text-muted small">لا تُنشأ تلقائياً — أدخل اسم كل مكوّن ودرجته العظمى.</p>
        @foreach($componentRows as $i => $row)
        <div class="row g-2 mb-1">
            <div class="col-md-7"><input wire:model="componentRows.{{ $i }}.name" placeholder="اسم المكوّن (مثال: كتاب/واجب/اختبار)" class="form-control form-control-sm"></div>
            <div class="col-md-3"><input type="number" step="0.01" wire:model="componentRows.{{ $i }}.max" class="form-control form-control-sm"></div>
            <div class="col-md-2"><button type="button" wire:click="removeComponentRow({{ $i }})" class="btn btn-sm btn-outline-danger w-100">حذف</button></div>
        </div>
        @endforeach
        <button type="button" wire:click="addComponentRow" class="btn btn-sm btn-outline-secondary">+ صف</button>
        <div class="mt-2">
            <button wire:click="saveComponents" class="btn btn-sm btn-primary">حفظ المكونات</button>
            <button type="button" wire:click="cancelComponents" class="btn btn-sm btn-secondary">إلغاء</button>
        </div>
    </div></div>
    @endif
    @else
    <div class="text-muted small">اختر العام والفصل والصف لعرض/إدارة المواد المقررة.</div>
    @endif
</div>
