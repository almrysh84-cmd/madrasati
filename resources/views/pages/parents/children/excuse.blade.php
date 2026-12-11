@extends('layouts.master')

@section('title')تقديم مبرر غياب@stop

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm" dir="rtl">
                <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-file-medical"></i> تقديم مبرر غياب</h5></div>
                <div class="card-body">
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between"><span>الطالب</span><strong>{{ $student->getTranslation('name','ar') }}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>تاريخ الحصة</span><strong>{{ $attendance->attendence_date }}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>الحالة</span>
                            @if($attendance->attendence_status)
                                <span class="badge bg-success">حاضر</span>
                            @else
                                <span class="badge bg-danger">غائب</span>
                            @endif
                        </li>
                    </ul>
                    @if($attendance->excuse_status !== 'none')
                    <div class="alert alert-info small">تم تقديم مبرر سابقاً وحالته:
                        <strong>{{ ['none'=>'لا يوجد','pending'=>'قيد المراجعة','approved'=>'معتمد','rejected'=>'مرفوض'][$attendance->excuse_status] }}</strong>
                    </div>
                    @endif
                    <form method="post" action="{{ route('sons.excuse.store', $attendance->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">نص المبرر <span class="text-danger">*</span></label>
                            <textarea name="excuse_reason" class="form-control" rows="4" required maxlength="500" placeholder="اكتب سبب الغياب بوضوح...">{{ old('excuse_reason', $attendance->excuse_reason) }}</textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> تقديم المبرر</button>
                            <a href="{{ route('sons.attendances') }}" class="btn btn-outline-secondary">رجوع</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
