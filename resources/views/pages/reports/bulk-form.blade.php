@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white"><h5 class="mb-0 text-primary"><i class="fas fa-file-export"></i> تقارير PDF جماعية</h5></div>
        <div class="card-body">
            @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
            <form action="{{ route('reports.bulk.generate') }}" method="POST">
                @csrf
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small">رقم الشعبة *</label><input name="section_id" type="number" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small">نوع التقرير *</label>
                        <select name="type" class="form-select form-select-sm">
                            @foreach($types as $t)<option value="{{ $t }}">{{ ['transcript'=>'كشف درجات','attendance'=>'تقرير حضور','grades_sheet'=>'كشف درجات مبسّط'][$t] }}</option>@endforeach
                        </select></div>
                    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary btn-sm w-100" type="submit"><i class="fas fa-play"></i> توليد التقارير</button></div>
                </div>
                <div class="form-text mt-2">يتم التوليد في الخلفية (chunk 50 + ZIP عند >50 صفحة). سيصلك إشعار بالملف عند الانتهاء.</div>
            </form>
        </div>
    </div>
</div>
@endsection
