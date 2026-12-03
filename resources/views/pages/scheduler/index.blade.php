@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
  <div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-clock"></i> المهام المجدولة</h5></div>
    <div class="card-body">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      <div class="table-responsive"><table class="table table-hover">
        <thead class="table-light"><tr><th>المهمة</th><th>الوصف</th><th>التكرار</th><th>الحالة</th><th>آخر تشغيل</th><th>النتيجة</th><th>المدة</th><th></th></tr></thead>
        <tbody>
        @foreach($tasks as $t)
        <tr>
          <td><code>{{ $t->name }}</code></td><td>{{ $t->description_ar }}</td><td><small>{{ $t->cron }}</small></td>
          <td><span class="badge bg-{{ $t->enabled?'success':'secondary' }}">{{ $t->enabled?'مفعّلة':'معطّلة' }}</span></td>
          <td><small>{{ $t->last_run_at?->diffForHumans() ?? 'لم تُشغّل' }}</small></td>
          <td><span class="badge bg-{{ ['success'=>'success','failed'=>'danger','never'=>'secondary'][$t->last_result] ?? 'secondary' }}">{{ $t->last_result }}</span></td>
          <td><small>{{ $t->last_duration_ms }}ms</small></td>
          <td class="text-end">
            <form method="POST" action="{{ route('scheduler.toggle', $t->id) }}" style="display:inline">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $t->enabled?'تعطيل':'تفعيل' }}</button></form>
            <form method="POST" action="{{ route('scheduler.run', $t->name) }}" style="display:inline">@csrf<button class="btn btn-sm btn-outline-primary">تشغيل الآن</button></form>
          </td>
        </tr>
        @endforeach
        </tbody>
      </table></div>
    </div>
  </div>
</div>
@endsection
