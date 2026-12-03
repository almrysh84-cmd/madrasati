@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between flex-wrap gap-2">
            <h5 class="mb-0"><i class="fas fa-bell"></i> كل الإشعارات</h5>
            <div class="d-flex gap-2">
                <select class="form-select form-select-sm" onchange="window.location='?type='+this.value">
                    <option value="">كل الأنواع</option>
                    @foreach(['fee','grade','violation','attendance','payment','announcement','job'] as $t)
                    <option value="{{ $t }}" @if(request('type')===$t) selected @endif>{{ ['fee'=>'رسوم','grade'=>'درجات','violation'=>'مخالفات','attendance'=>'حضور','payment'=>'مدفوعات','announcement'=>'إعلانات','job'=>'مهام'][$t] }}</option>
                    @endforeach
                </select>
                <form action="{{ route('notifications.markAllRead') }}" method="POST">@csrf<button class="btn btn-outline-secondary btn-sm">تعليم الكل كمقروء</button></form>
            </div>
        </div>
        <div class="list-group list-group-flush">
            @forelse($notifications as $n)
            <div class="list-group-item {{ $n->read_at ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between">
                    <div>
                        <span class="fw-semibold">{{ $n->data['title'] ?? 'إشعار' }}</span>
                        @if(!$n->read_at)<span class="badge bg-primary ms-1">جديد</span>@endif
                    </div>
                    <small class="text-muted">{{ $n->created_at?->diffForHumans() }}</small>
                </div>
                <div class="text-muted small">{{ $n->data['body'] ?? '' }}</div>
                @if(!$n->read_at)
                <form action="{{ route('notifications.markRead', $n->id) }}" method="POST">@csrf<button class="btn btn-link btn-sm p-0">تعليم كمقروء</button></form>
                @endif
            </div>
            @empty
            <div class="list-group-item text-center text-muted py-4">لا إشعارات</div>
            @endforelse
        </div>
        <div class="card-footer">{{ $notifications->links() }}</div>
    </div>
</div>
@endsection
