@extends('layouts.master')

@section('title')التقرير الشهري للحضور@stop

@section('content')
<div class="container-fluid" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-chart-bar"></i> التقرير الشهري للحضور</h5></div>
        <div class="card-body">
            <form method="get" class="row g-2 mb-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">المرحلة</label>
                    <select name="grade_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">— الكل —</option>
                        @foreach($grades as $g)<option value="{{ $g->id }}" @if((string)$gradeId===(string)$g->id) selected @endif>{{ $g->getTranslation('Name','ar') }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">الصف</label>
                    <select name="classroom_id" class="form-select form-select-sm" onchange="this.form.submit()" @if(!$gradeId) disabled @endif>
                        <option value="">— الكل —</option>
                        @foreach($classrooms as $c)<option value="{{ $c->id }}" @if((string)$classroomId===(string)$c->id) selected @endif>{{ $c->getTranslation('Name_Class','ar') }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">الشعبة</label>
                    <select name="section_id" class="form-select form-select-sm" onchange="this.form.submit()" @if(!$classroomId) disabled @endif>
                        <option value="">— الكل —</option>
                        @foreach($sections as $s)<option value="{{ $s->id }}" @if((string)$sectionId===(string)$s->id) selected @endif>{{ $s->getTranslation('Name_Section','ar') }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">الشهر</label>
                    <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" onchange="this.form.submit()">
                </div>
            </form>

            @if($report->isEmpty())
                <div class="alert alert-secondary mb-0">لا توجد بيانات حضور للفلاتر المحددة.</div>
            @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center align-middle">
                    <thead class="table-light">
                        <tr><th>#</th><th>الطالب</th><th>إجمالي</th><th>حاضر</th><th>متأخر</th><th>غائب</th><th>مبرَّر</th><th>نسبة الحضور</th></tr>
                    </thead>
                    <tbody>
                        @foreach($report as $i => $r)
                        <tr class="{{ $r['rate'] !== null && $r['rate'] < 75 ? 'table-warning' : '' }}">
                            <td>{{ $i+1 }}</td>
                            <td>{{ $r['student'] }}</td>
                            <td>{{ $r['total'] }}</td>
                            <td class="text-success">{{ $r['present'] }}</td>
                            <td class="text-warning">{{ $r['late'] }}</td>
                            <td class="text-danger">{{ $r['absent'] }}</td>
                            <td class="text-info">{{ $r['excused'] }}</td>
                            <td><strong class="{{ $r['rate'] !== null && $r['rate'] < 75 ? 'text-danger' : 'text-primary' }}">{{ $r['rate'] !== null ? $r['rate'].'%' : '—' }}</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
