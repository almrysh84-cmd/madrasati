@extends('layouts.master')

@section('title')
الملف الأكاديمي — {{ $student->getTranslation('name','ar') }}
@stop

@section('content')
@php
    $att = $profile['attendance'];
    $gr  = $profile['grades'];
@endphp

<div class="container-fluid">
    <div class="card shadow-sm mb-3" dir="rtl">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="mb-0 text-primary"><i class="fas fa-id-card"></i> الملف الأكاديمي</h5>
            <div class="text-end">
                <div class="fw-bold">{{ $student->getTranslation('name','ar') }}</div>
                <small class="text-muted">{{ $profile['enrollment']['grade_name'] }} — {{ $profile['enrollment']['classroom'] }} — {{ $profile['enrollment']['section'] }}</small>
            </div>
        </div>
        <div class="card-body">
            @if(!empty($profile['followUp']))
            <div class="alert alert-warning"><i class="fas fa-triangle-exclamation"></i> <strong>تنبيه متابعة:</strong>
                <ul class="mb-0">@foreach($profile['followUp'] as $f)<li>{{ $f['msg'] }}</li>@endforeach</ul>
            </div>
            @endif

            <div class="row mb-3">
                <div class="col-md-3"><div class="card card-statistics"><div class="card-body text-center"><i class="fas fa-calendar-day text-info"></i><div class="text-muted small">السنة الدراسية</div><strong>{{ $profile['enrollment']['academic_year'] }}</strong></div></div></div>
                <div class="col-md-3"><div class="card card-statistics"><div class="card-body text-center"><i class="fas fa-user-tie text-primary"></i><div class="text-muted small">ولي الأمر</div><strong>{{ $student->myparent?->Name_Father ?? '—' }}</strong></div></div></div>
                <div class="col-md-3"><div class="card card-statistics"><div class="card-body text-center"><i class="fas fa-clipboard-check text-success"></i><div class="text-muted small">نسبة الحضور</div><strong class="text-{{ $att['rate'] !== null && $att['rate'] < 75 ? 'danger' : 'success' }}">{{ $att['rate'] !== null ? $att['rate'].'%' : '—' }}</strong></div></div></div>
                <div class="col-md-3"><div class="card card-statistics"><div class="card-body text-center"><i class="fas fa-award text-warning"></i><div class="text-muted small">المعدل العام</div><strong class="text-primary">{{ $gr['overall'] !== null ? number_format($gr['overall'],1) : '—' }}</strong></div></div></div>
            </div>

            <div class="card mb-3">
                <div class="card-header bg-light"><h6 class="mb-0"><i class="fas fa-history text-primary"></i> السجل الأكاديمي الزمني</h6></div>
                <div class="card-body p-2">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center mb-0">
                            <thead class="table-light"><tr><th>السنة</th><th>المرحلة</th><th>الفصل</th><th>الشعبة</th><th>المعدل</th><th>الحالة</th><th>المُعتمِد</th></tr></thead>
                            <tbody>
                            @foreach($profile['history'] as $h)
                                <tr class="{{ $h['status']==='current' ? 'table-success' : ($h['status']==='rejected' ? 'table-danger' : '') }}">
                                    <td>{{ $h['year'] }}</td><td>{{ $h['grade'] }}</td><td>{{ $h['classroom'] }}</td><td>{{ $h['section'] }}</td>
                                    <td>{{ $h['average'] !== null ? number_format($h['average'],1) : '—' }}</td>
                                    <td><span class="badge bg-{{ $h['status']==='current' ? 'success' : ($h['status']==='approved' ? 'primary' : ($h['status']==='rejected' ? 'danger' : 'warning')) }}">{{ $h['status_ar'] }}</span></td>
                                    <td>{{ $h['reviewer'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light"><h6 class="mb-0"><i class="fas fa-clipboard-check text-success"></i> ملخص الحضور</h6></div>
                        <div class="card-body">
                            @if($att['total'] === 0)
                                <p class="text-muted mb-0">لا توجد سجلات حضور بعد.</p>
                            @else
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between"><span>إجمالي السجلات</span><strong>{{ $att['total'] }}</strong></li>
                                    <li class="list-group-item d-flex justify-content-between"><span>حاضر</span><strong class="text-success">{{ $att['present'] }}</strong></li>
                                    <li class="list-group-item d-flex justify-content-between"><span>متأخر</span><strong class="text-warning">{{ $att['late'] }}</strong></li>
                                    <li class="list-group-item d-flex justify-content-between"><span>غائب</span><strong class="text-danger">{{ $att['absent'] }}</strong></li>
                                    <li class="list-group-item d-flex justify-content-between"><span>غياب مبرَّر</span><strong class="text-info">{{ $att['excused'] }}</strong></li>
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light d-flex justify-content-between"><h6 class="mb-0"><i class="fas fa-award text-warning"></i> ملخص الدرجات</h6>
                            @if($gr['overall'] !== null)<span class="badge bg-primary">المعدل: {{ number_format($gr['overall'],1) }}</span>@endif
                        </div>
                        <div class="card-body p-2">
                            @if($gr['count'] === 0)
                                <p class="text-muted mb-0">لا توجد درجات بعد.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover text-center mb-0">
                                        <thead class="table-light"><tr><th>المادة</th><th>المتوسط</th><th>عدد الاختبارات</th></tr></thead>
                                        <tbody>
                                        @foreach($gr['subjects'] as $s)<tr class="{{ $s['avg'] < 50 ? 'table-danger' : '' }}"><td>{{ $s['subject'] }}</td><td>{{ number_format($s['avg'],1) }}</td><td>{{ $s['count'] }}</td></tr>@endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
