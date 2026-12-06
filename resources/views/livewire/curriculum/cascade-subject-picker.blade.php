<div class="container py-3">
    <h4>منتقي المواد المتدرج (لإسناد المعلم)</h4>
    <p class="text-muted small">التسلسل الإجباري: العام ← الفصل ← الصف ← (المسار) ← المواد. تُعرض فقط المواد النشطة المطابقة لـcurriculum_items. التحقق خادمي عند الحفظ.</p>
    @if(session('msg'))<div class="alert alert-info small">{{ session('msg') }}</div>@endif

    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <label class="small">العام</label>
            <select wire:model="yearId" class="form-select form-select-sm"><option value="">—</option>@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="small">الفصل</label>
            <select wire:model="termId" class="form-select form-select-sm"><option value="">—</option>@foreach($terms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="small">الصف</label>
            <select wire:model="gradeId" class="form-select form-select-sm"><option value="">—</option>@foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-3">
            <label class="small">المسار</label>
            <select wire:model="trackId" class="form-select form-select-sm"><option value="">—</option>@foreach($tracks as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
        </div>
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" wire:model="showInactive" class="form-check-input" id="cs"><label for="cs" class="form-check-label small">إظهار المعطّلة (للمدير)</label>
    </div>

    @if($subjects->isNotEmpty())
    <table class="table table-sm">
        <thead><tr><th></th><th>المادة</th><th>الرمز</th></tr></thead>
        <tbody>
        @foreach($subjects as $s)
            <tr><td><input type="radio" wire:model="selectedSubjectId" value="{{ $s->id }}"></td><td>{{ $s->name }}</td><td><code>{{ $s->code }}</code></td></tr>
        @endforeach
        </tbody>
    </table>
    <button wire:click="saveAssignment" class="btn btn-sm btn-primary">تحقق وحفظ الإسناد</button>
    @else
    <div class="text-muted small">اختر العام/الفصل/الصف لعرض المواد النشطة المخصصة لهذا التحديد.</div>
    @endif
</div>
