@extends('layouts.master')

@section('title')مراجعة مبررات الغياب@stop

@section('content')
<div class="container-fluid" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary"><i class="fas fa-tasks"></i> مراجعة مبررات الغياب</h5>
            <div class="btn-group btn-group-sm">
                <a href="{{ route('attendance.excuses', ['status'=>'pending']) }}" class="btn {{ $status==='pending'?'btn-primary':'btn-outline-primary' }}">قيد المراجعة</a>
                <a href="{{ route('attendance.excuses', ['status'=>'approved']) }}" class="btn {{ $status==='approved'?'btn-success':'btn-outline-success' }}">معتمدة</a>
                <a href="{{ route('attendance.excuses', ['status'=>'rejected']) }}" class="btn {{ $status==='rejected'?'btn-danger':'btn-outline-danger' }}">مرفوضة</a>
            </div>
        </div>
        <div class="card-body">
            @if($attendances->isEmpty())
                <div class="alert alert-secondary mb-0">لا توجد مبررات في هذه الحالة.</div>
            @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center align-middle">
                    <thead class="table-light">
                        <tr><th>الطالب</th><th>التاريخ</th><th>الصف/الشعبة</th><th>المبرر</th><th>إجراء</th></tr>
                    </thead>
                    <tbody>
                    @foreach($attendances as $a)
                        <tr>
                            <td>{{ $a->students?->getTranslation('name','ar') ?? '—' }}</td>
                            <td>{{ $a->attendence_date }}</td>
                            <td>{{ $a->grade?->getTranslation('Name','ar') ?? '—' }} / {{ $a->section?->getTranslation('Name_Section','ar') ?? '—' }}</td>
                            <td class="text-start small">{{ $a->excuse_reason ?? '—' }}</td>
                            <td>
                                @if($a->excuse_status === 'pending')
                                <form method="post" action="{{ route('attendance.excuses.review', $a->id) }}" class="d-inline-flex gap-1" onsubmit="return confirm('تأكيد الإجراء؟')">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button class="btn btn-success btn-sm"><i class="fas fa-check"></i> اعتماد</button>
                                </form>
                                <form method="post" action="{{ route('attendance.excuses.review', $a->id) }}" class="d-inline" onsubmit="return confirm('تأكيد الرفض؟')">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button class="btn btn-danger btn-sm"><i class="fas fa-times"></i> رفض</button>
                                </form>
                                @else
                                    <span class="badge bg-{{ $a->excuse_status==='approved'?'success':'danger' }}">{{ $a->excuse_status==='approved'?'معتمد':'مرفوض' }}</span>
                                    <small class="text-muted d-block">{{ $a->excuser?->name }} — {{ $a->excused_at?->format('Y-m-d') }}</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center">{{ $attendances->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
