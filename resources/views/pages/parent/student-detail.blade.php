@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white"><h6 class="mb-0">تفاصيل الطالب: {{ $child['name'] }}</h6></div>
        <div class="card-body">
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span>المرحلة/الفصل</span><strong>{{ $child['grade'] }} / {{ $child['classroom'] }}</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>المعدّل</span><strong class="text-success">{{ $child['gpa'] ?? '-' }}</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>رسوم مستحقة</span><strong class="text-warning">{{ number_format($child['fees_due'],0) }} YER</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>مخالفات الشهر</span><strong class="text-danger">{{ $child['violations'] }}</strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>الحضور</span><strong>{{ $child['present'] }} حاضر / {{ $child['absent'] }} غائب</strong></li>
            </ul>
        </div>
    </div>
</div>
@endsection
