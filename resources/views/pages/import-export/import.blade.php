@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-file-import"></i> استيراد Excel/CSV</h5></div>
    <div class="card-body">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      <div class="mb-2 small text-muted">الخطوات: تنزيل قالب ← تعبئة ← رفع ← معاينة ← تأكيد. حد 10,000 صف.</div>
      <div class="mb-2">@foreach($entities as $e)<a href="{{ route('import.template', $e) }}" class="btn btn-outline-secondary btn-sm me-1">قالب {{ ['students'=>'طلاب','teachers'=>'معلمون','grades'=>'درجات','attendance'=>'حضور','fees'=>'رسوم','parents'=>'أولياء'][$e] }}</a>@endforeach</div>
      <form action="{{ route('import.upload') }}" method="POST" enctype="multipart/form-data">@csrf
        <div class="row g-2">
          <div class="col-md-4"><label class="form-label small">الكيان</label><select name="entity" class="form-select form-select-sm">@foreach($entities as $e)<option value="{{ $e }}">{{ ['students'=>'طلاب','teachers'=>'معلمون','grades'=>'درجات','attendance'=>'حضور','fees'=>'رسوم','parents'=>'أولياء'][$e] }}</option>@endforeach</select></div>
          <div class="col-md-4"><label class="form-label small">الملف (xlsx/csv)</label><input type="file" name="file" class="form-control form-control-sm" required></div>
          <div class="col-md-2"><label class="form-label small">الوضع</label><select name="mode" class="form-select form-select-sm"><option value="upsert">تحديث أو إضافة</option><option value="insert_only">إضافة فقط</option><option value="update_only">تحديث فقط</option></select></div>
          <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-sm w-100">رفع</button></div>
        </div>
      </form>
    </div>
  </div>
  <div class="card shadow-sm">
    <div class="card-header bg-white"><h6 class="mb-0">سجل الاستيراد</h6></div>
    <div class="table-responsive"><table class="table table-sm"><thead class="table-light"><tr><th>الكيان</th><th>الملف</th><th>الحالة</th><th>المستوردة</th><th>الأخطاء</th><th>التاريخ</th><th></th></tr></thead><tbody>
    @foreach($logs as $l)<tr><td>{{ $l->entity }}</td><td>{{ $l->original_filename }}</td><td><span class="badge bg-secondary">{{ $l->status }}</span></td><td>{{ $l->imported_rows }}</td><td>{{ $l->error_rows }}</td><td>{{ $l->created_at->diffForHumans() }}</td><td>@if($l->isRollbackable())<form method="POST" action="{{ route('import.rollback', $l->id) }}">@csrf<button class="btn btn-link btn-sm text-danger p-0" onclick="return confirm('تراجع؟')">تراجع</button></form>@endif</td></tr>@endforeach
    </tbody></table></div>
  </div>
</div>
@endsection
