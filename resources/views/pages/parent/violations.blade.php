@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <h5 class="mb-3 text-danger"><i class="fas fa-exclamation-triangle"></i> مخالفات الأبناء</h5>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light"><tr><th>الطالب</th><th>النوع</th><th>الخطورة</th><th>التاريخ</th><th>الإجراء</th></tr></thead>
            <tbody>
            @forelse($violations as $v)
                <tr><td>{{ $v->student?->name }}</td><td>{{ $v->type?->name_ar }}</td>
                    <td><span class="badge bg-{{ ['low'=>'success','medium'=>'warning','high'=>'danger'][$v->severity] }}">{{ ['low'=>'منخفض','medium'=>'متوسط','high'=>'عالٍ'][$v->severity] }}</span></td>
                    <td>{{ $v->occurred_on->format('Y-m-d') }}</td><td>{{ $v->action_taken_ar }}</td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">لا توجد مخالفات — الحمد لله.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
