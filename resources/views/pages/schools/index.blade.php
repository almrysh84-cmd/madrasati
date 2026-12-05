@extends('layouts.master')
@section('title', 'المدارس')
@section('page-header')
@endsection
@section('PageTitle', 'إدارة المدارس')
@section('content')
<div class="row">
    <div class="col-md-12 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title">المدارس المسجّلة</h4>
                    <a href="{{ route('schools.create') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-plus"></i> إضافة مدرسة جديدة
                    </a>
                </div>

                @if(session('message'))
                    <div class="alert alert-success">{{ session('message') }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center">
                        <thead class="thead-light">
                            <tr>
                                <th>الشعار</th>
                                <th>اسم المدرسة</th>
                                <th>الرابط الخاص</th>
                                <th>الخطة</th>
                                <th>عدد الطلاب</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($schools as $s)
                                <tr>
                                    <td>
                                        @if($s->logo)
                                            <img src="{{ asset('storage/'.$s->logo) }}" alt="" style="width:42px;height:42px;border-radius:8px;object-fit:cover">
                                        @else
                                            <div style="width:42px;height:42px;border-radius:8px;background:#e2e8f0;display:flex;align-items:center;justify-content:center;margin:auto"><i class="fa fa-school text-muted"></i></div>
                                        @endif
                                    </td>
                                    <td>{{ $s->name }}<br><small class="text-muted">{{ $s->email }}</small></td>
                                    <td><a href="{{ url('/school/'.$s->slug) }}" target="_blank" title="فتح صفحة المدرسة"><code>{{ url('/school/'.$s->slug) }}</code></a></td>
                                    <td><span class="badge badge-{{ ['free'=>'secondary','pro'=>'primary','enterprise'=>'success'][$s->plan] ?? 'secondary' }}">{{ $s->plan }}</span></td>
                                    <td>{{ \App\Models\Student::withoutGlobalScope('tenant')->where('tenant_id', $s->id)->count() }}</td>
                                    <td>
                                        @if($s->is_active)
                                            <span class="badge badge-success">مفعّلة</span>
                                        @else
                                            <span class="badge badge-danger">متوقفة</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('schools.edit', $s) }}" class="btn btn-warning btn-sm" title="تعديل"><i class="fa fa-edit"></i></a>
                                        <form action="{{ route('schools.toggle', $s) }}" method="POST" style="display:inline">@csrf<button class="btn btn-{{ $s->is_active?'danger':'success' }} btn-sm" title="{{ $s->is_active?'إيقاف':'تفعيل' }}"><i class="fa fa-power-off"></i></button></form>
                                        <a href="{{ route('schools.switch', $s) }}" class="btn btn-info btn-sm" title="معاينة بهذه المدرسة"><i class="fa fa-eye"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $schools->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
