<div class="container py-3">
    <h4>دليل المواد</h4>
    @if(session('msg'))<div class="alert alert-info small">{{ session('msg') }}</div>@endif

    <form wire:submit="add" class="row g-2 mb-3">
        <div class="col-md-5"><input wire:model="name" placeholder="اسم المادة" class="form-control form-control-sm"></div>
        <div class="col-md-4"><input wire:model="code" placeholder="رمز (اختياري)" class="form-control form-control-sm"></div>
        <div class="col-md-3"><button class="btn btn-sm btn-primary w-100">إضافة مادة مخصصة</button></div>
    </form>

    <div class="form-check mb-2">
        <input type="checkbox" wire:model="showInactive" class="form-check-input" id="si">
        <label for="si" class="form-check-label small">إظهار المعطّلة</label>
    </div>

    <table class="table table-sm">
        <thead><tr><th>المادة</th><th>الرمز</th><th>الحالة</th><th>تفعيل/تعطيل</th></tr></thead>
        <tbody>
        @foreach($subjects as $s)
            <tr>
                <td>{{ $s->name }}</td>
                <td><code>{{ $s->code }}</code></td>
                <td>@if($s->is_active)<span class="badge bg-success">مفعّلة</span>@else<span class="badge bg-secondary">معطّلة</span>@endif</td>
                <td><button wire:click="toggle({{ $s->id }})" class="btn btn-sm btn-outline-secondary">{{ $s->is_active ? 'تعطيل' : 'تفعيل' }}</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
