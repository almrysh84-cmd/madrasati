@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
  <div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-graduation-cap"></i> ترقية الفصول — نهاية العام</h5></div>
    <div class="card-body">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      <ol class="text-muted small mb-3">
        <li>اختر السنة الحالية والجديدة + المرحلة.</li><li>اضغط «معاينة».</li><li>عدّل قرار كل طالب إن لزم.</li><li>نفّذ (في الخلفية + تقرير PDF).</li>
      </ol>
      <div class="row g-2 mb-3">
        <div class="col-md-3"><label class="form-label small">السنة الحالية</label><select id="from_year" class="form-select form-select-sm">@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small">السنة الجديدة</label><select id="to_year" class="form-select form-select-sm">@foreach($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small">المرحلة</label><select id="grade_id" class="form-select form-select-sm">@foreach($grades as $g)<option value="{{ $g->id }}">{{ $g->Name }}</option>@endforeach</select></div>
        <div class="col-md-3 d-flex align-items-end"><button id="previewBtn" class="btn btn-outline-primary btn-sm w-100">معاينة القرارات</button></div>
      </div>
      <form id="execForm" action="{{ route('promotion.execute') }}" method="POST">@csrf
        <input type="hidden" name="from_year" id="ef"><input type="hidden" name="to_year" id="et">
        <div class="table-responsive"><table class="table table-sm" id="previewTable"><thead class="table-light"><tr><th>الطالب</th><th>المعدّل</th><th>القرار</th></tr></thead><tbody></tbody></table></div>
        <button class="btn btn-success btn-sm" type="submit"><i class="fas fa-play"></i> تنفيذ الترقية</button>
      </form>
    </div>
  </div>
</div>
<script>
document.getElementById('previewBtn').onclick = function(){
  const fy=document.getElementById('from_year').value, ty=document.getElementById('to_year').value, g=document.getElementById('grade_id').value;
  fetch('{{ route("promotion.preview") }}',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({from_year:fy,to_year:ty,grade_id:g})})
   .then(r=>r.json()).then(d=>{
     document.getElementById('ef').value=d.from_year; document.getElementById('et').value=d.to_year;
     const tb=document.querySelector('#previewTable tbody'); tb.innerHTML='';
     d.rows.forEach(r=>{const tr=document.createElement('tr');
       tr.innerHTML='<td>'+r.name+'</td><td>'+(r.gpa||'-')+'</td><td><select name="decisions['+r.student_id+']" class="form-select form-select-sm"><option value="promote" '+(r.decision==='promote'?'selected':'')+'>ترقية</option><option value="repeat" '+(r.decision==='repeat'?'selected':'')+'>إعادة</option><option value="graduate" '+(r.decision==='graduate'?'selected':'')+'>تخرّج</option></select></td>';
       tb.appendChild(tr);});
   });
};
</script>
@endsection
