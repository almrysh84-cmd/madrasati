@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-server"></i> النظام والصيانة</h5></div>
    <div class="card-body">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      <ul class="list-group list-group-flush mb-3">
        <li class="list-group-item d-flex justify-content-between"><span>إصدار Laravel</span><strong>{{ $laravel }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>إصدار PHP</span><strong>{{ $php }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>وضع الصيانة</span>
          <span class="badge bg-{{ $inMaintenance?'danger':'success' }}">{{ $inMaintenance?'مفعّل':'معطّل' }}</span></li>
        <li class="list-group-item d-flex justify-content-between"><span>سجلات يتيمة (حضور)</span><strong class="text-warning">{{ $orphanAttendance }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>سجلات يتيمة (درجات)</span><strong class="text-warning">{{ $orphanGrades }}</strong></li>
      </ul>
      <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('system.health') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-heartbeat"></i> فحص الصحة</a>
        <form method="POST" action="{{ route('system.maintenance') }}">@csrf<input type="checkbox" name="confirm" required onchange="this.value=this.checked?'1':''" class="form-check-input"> <small class="ms-1">تأكيد</small>
          <button class="btn btn-outline-warning btn-sm" type="submit">{{ $inMaintenance?'رفع الصيانة':'تفعيل الصيانة' }}</button></form>
        <form method="POST" action="{{ route('system.backup') }}">@csrf<input type="checkbox" name="confirm" required onchange="this.value=this.checked?'1':''" class="form-check-input"> <small class="ms-1">تأكيد مزدوج</small>
          <button class="btn btn-outline-danger btn-sm" type="submit"><i class="fas fa-database"></i> نسخ احتياطي الآن</button></form>
      </div>
    </div>
  </div>
</div>
@endsection
