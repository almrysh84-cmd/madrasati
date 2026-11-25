@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h5 class="mb-0 text-success"><i class="fas fa-file-export"></i> تصدير Excel</h5></div>
    <div class="card-body">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      <form action="{{ route('export.run') }}" method="POST">@csrf
        <div class="row g-2">
          <div class="col-md-6"><label class="form-label small">الكيان</label><select name="entity" class="form-select form-select-sm"><option value="students">طلاب</option><option value="teachers">معلمون</option><option value="grades">درجات</option></select></div>
          <div class="col-md-2 d-flex align-items-end"><button class="btn btn-success btn-sm">تصدير</button></div>
        </div>
        <div class="form-text mt-2">حد 50,000 صف. تنتهي الصلاحية بعد 7 أيام.</div>
      </form>
    </div>
  </div>
  <div class="card shadow-sm">
    <div class="card-header bg-white"><h6 class="mb-0">سجل التصدير</h6></div>
    <table class="table table-sm"><thead class="table-light"><tr><th>الكيان</th><th>الحالة</th><th>الصفوف</th><th>الانتهاء</th><th></th></tr></thead><tbody>
    @foreach($logs as $l)<tr><td>{{ $l->entity }}</td><td><span class="badge bg-secondary">{{ $l->status }}</span></td><td>{{ $l->rows }}</td><td>{{ $l->expires_at?->diffForHumans() }}</td><td>@if($l->status==='completed' && !$l->isExpired())<a href="{{ route('export.download', $l->id) }}" class="btn btn-sm btn-outline-primary">تنزيل</a>@endif</td></tr>@endforeach
    </tbody></table>
  </div>
</div>
@endsection
