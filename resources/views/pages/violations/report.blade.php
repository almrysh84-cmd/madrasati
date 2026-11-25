@extends('layouts.master')
@section('content')
<div class="container-fluid py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between">
            <h5 class="mb-0 text-danger"><i class="fas fa-chart-bar"></i> لوحة المخالفات — {{ $month }}</h5>
            <a href="?pdf=1&month={{ $month }}&section_id={{ $sectionId ?? '' }}" class="btn btn-danger btn-sm"><i class="fas fa-file-pdf"></i> تقرير PDF</a>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead class="table-light"><tr><th>#</th><th>الطالب</th><th>مجموع النقاط</th><th>عدد المخالفات</th></tr></thead>
                <tbody>
                @foreach($top as $i=>$t)
                <tr><td>{{ $i+1 }}</td><td>{{ $t['name'] }}</td><td><span class="badge bg-danger">{{ $t['total'] }}</span></td><td>{{ $t['count'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
