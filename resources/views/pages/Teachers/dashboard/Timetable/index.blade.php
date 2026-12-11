@extends('layouts.master')

@section('title')
جدول حصصي — المعلم
@stop

@section('content')
@php
    $t = auth('teacher')->user();
    $svc = app(\App\Services\TimetableService::class);
    $periods = \App\Models\Period::orderBy('number')->get();
    $grid = $svc->gridForTeacher((int) $t->id);
    $days = \App\Services\TimetableService::DAYS;
@endphp

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm" dir="rtl">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-primary"><i class="fas fa-table"></i> جدول حصصي الأسبوعي</h5>
                    <span class="badge bg-info">{{ $t->getTranslation('name','ar') }}</span>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border small">
                        <i class="fas fa-info-circle text-primary"></i>
                        الأحد → الأربعاء (6 حصص) — الخميس (5 حصص) — الجمعة والسبت إجازة.
                    </div>
                    @if(empty(array_filter($grid)))
                    <div class="alert alert-secondary">لا توجد حصص مُسندة إليك في الجدول بعد.</div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>الفترة</th>
                                    @foreach($days as $d)<th>{{ $d }}</th>@endforeach
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($periods as $p)
                            <tr>
                                <td class="fw-bold small">{{ $p->name_ar ?: 'حصة '.$p->number }}<br><small class="text-muted">{{ $p->start_time }}</small></td>
                                @foreach($days as $d)
                                @php $slot = $grid[$d][$p->id] ?? null; $isBreak = (bool) $p->is_break; @endphp
                                <td class="p-2 {{ $isBreak ? 'table-warning' : '' }}">
                                    @if($isBreak)
                                        <span class="badge bg-warning text-dark">استراحة</span>
                                    @elseif($slot && $slot->subject)
                                        <div class="fw-bold text-primary">{{ $slot->subject->getTranslation('name','ar') }}</div>
                                        <small class="text-muted">{{ $slot->section?->getTranslation('Name_Section','ar') }}</small>
                                        @if($slot->room)<div><small class="text-info"><i class="fas fa-door-open"></i> {{ $slot->room }}</small></div>@endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                @endforeach
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
