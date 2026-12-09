@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        الرسائل — الطلاب
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        الرسائل — الطلاب
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-comments"></i> محادثات مع الطلاب
                    </h5>
                </div>
                <div class="card-body" style="font-family: 'Cairo', sans-serif">
                    @if($students->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            لا توجد محادثات بعد. سيبدأ الطلاب المحادثة معك من صفحة موادهم.
                        </div>
                    @else
                        <div class="list-group">
                            @foreach($students as $student)
                                <a href="{{ route('teacher.student_messages.show', $student->id) }}"
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-user-graduate text-primary ml-2"></i>
                                        <strong>{{ $student->getTranslation('name', 'ar') }}</strong>
                                        <small class="text-muted">— {{ $student->email }}</small>
                                    </div>
                                    @if(isset($unreadCounts[$student->id]) && $unreadCounts[$student->id] > 0)
                                        <span class="badge badge-danger badge-pill">
                                            {{ $unreadCounts[$student->id] }} رسالة جديدة
                                        </span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
