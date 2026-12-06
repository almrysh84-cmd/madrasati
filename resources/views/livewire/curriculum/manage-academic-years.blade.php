<div class="container py-3">
    <h4>الأعوام الدراسية والفصول</h4>
    @if(session('msg'))<div class="alert alert-info small">{{ session('msg') }}</div>@endif

    <form wire:submit="save" class="row g-2 mb-3">
        <div class="col-md-3"><input wire:model="name" placeholder="اسم العام (2026/2027)" class="form-control form-control-sm"></div>
        <div class="col-md-3"><input type="date" wire:model="startDate" class="form-control form-control-sm"></div>
        <div class="col-md-3"><input type="date" wire:model="endDate" class="form-control form-control-sm"></div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-primary">{{ $editId ? 'تحديث' : 'إضافة' }}</button>
            @if($editId)<button type="button" wire:click="cancel" class="btn btn-sm btn-secondary">إلغاء</button>@endif
        </div>
    </form>

    <table class="table table-sm">
        <thead><tr><th>العام</th><th>من</th><th>إلى</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody>
        @foreach($years as $y)
            <tr>
                <td>{{ $y->name }}</td>
                <td>{{ optional($y->start_date)->format('Y-m-d') }}</td>
                <td>{{ optional($y->end_date)->format('Y-m-d') }}</td>
                <td>
                    @if($y->is_closed)<span class="badge bg-secondary">مغلق</span>
                    @elseif($y->is_current)<span class="badge bg-success">حالي</span>
                    @else <span class="badge bg-light text-dark">مفتوح</span>@endif
                </td>
                <td>
                    <button wire:click="edit({{ $y->id }})" class="btn btn-sm btn-outline-secondary">تعديل</button>
                    <button wire:click="toggleCurrent({{ $y->id }})" class="btn btn-sm btn-outline-success">تعيين حالي</button>
                    <button wire:click="toggleClosed({{ $y->id }})" class="btn btn-sm btn-outline-warning">{{ $y->is_closed ? 'فتح' : 'إغلاق' }}</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($years->isEmpty())<div class="text-muted small">لا توجد أعوام بعد. يُنشأ العام الافتراضي تلقائياً عند إنشاء المدرسة.</div>@endif
</div>
