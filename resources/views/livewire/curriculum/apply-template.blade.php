<div class="container py-3">
    <h4>إعادة تطبيق القالب المنهجي</h4>
    <p class="text-muted small">للمدير المركزي فقط. تضيف الناقص ولا تحذف أو تستبدل أي إعداد، ولا تلمس الدرجات أو الإسناد.</p>
    @if(session('msg'))<div class="alert alert-info small">{{ session('msg') }}</div>@endif

    <form wire:submit="run" class="row g-2 mb-3">
        <div class="col-md-8">
            <select wire:model="schoolId" class="form-select form-select-sm">
                <option value="">اختر مدرسة…</option>
                @foreach($schools as $sc)<option value="{{ $sc->id }}">{{ $sc->name }} ({{ $sc->slug }})</option>@endforeach
            </select>
        </div>
        <div class="col-md-4"><button class="btn btn-sm btn-primary w-100">إعادة تطبيق القالب</button></div>
    </form>

    @if($report)
    <div class="card"><div class="card-body">
        <h6>تقرير التطبيق — المدرسة #{{ $report['tenant_id'] }}</h6>
        <table class="table table-sm mb-0">
            <thead><tr><th>الكيان</th><th>أُنشئ</th><th>تُخطّي (موجود)</th></tr></thead>
            <tbody>
            @foreach(['stages','grades','subjects','terms','curriculum_items'] as $k)
                <tr><td>{{ $k }}</td><td>{{ $report[$k]['created'] }}</td><td>{{ $report[$k]['skipped'] }}</td></tr>
            @endforeach
            <tr><td>academic_year</td><td>{{ $report['academic_year']['created'] }}</td><td>{{ $report['academic_year']['skipped'] }} ({{ $report['academic_year']['name'] }})</td></tr>
            </tbody>
        </table>
    </div></div>
    @endif
</div>
