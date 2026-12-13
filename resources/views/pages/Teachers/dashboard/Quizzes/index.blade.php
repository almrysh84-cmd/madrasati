@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    قائمة الاختبارات
@stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
@section('PageTitle')
    قائمة الاختبارات
@stop
<!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">
                    <div class="col-xl-12 mb-30">
                        <div class="card card-statistics h-100">
                            <div class="card-body">
                                <a href="{{route('quizzes.create')}}" class="btn btn-success btn-sm" role="button"
                                   aria-pressed="true">اضافة اختبار جديد</a>
                                <a href="{{route('questions.import.template')}}" class="btn btn-outline-success btn-sm"
                                   role="button" title="نزّل القالب، املأ الأسئلة، ثم استوردها لاختبارك">
                                    <i class="fas fa-file-excel"></i> قالب Excel للأسئلة</a><br><br>
                                <div class="table-responsive">
                                    <table id="datatable" class="table  table-hover table-sm table-bordered p-0"
                                           data-page-length="50"
                                           style="text-align: center">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>اسم الاختبار</th>
                                            <th>النوع</th>
                                            <th>اسم المعلم</th>
                                            <th>المرحلة الدراسية</th>
                                            <th>الصف الدراسي</th>
                                            <th>القسم</th>
                                            <th>العمليات</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($quizzes as $quizze)
                                            <tr>
                                                <td>{{ $loop->iteration}}</td>
                                                <td>{{$quizze->name}}</td>
                                                <td>
                                                    @if($quizze->exam_type == 'monthly')
                                                        <span class="badge badge-primary">شهري</span>
                                                    @elseif($quizze->exam_type == 'compensatory')
                                                        <span class="badge badge-warning">تعويضي</span>
                                                    @elseif($quizze->exam_type == 'activities')
                                                        <span class="badge badge-info">أنشطة</span>
                                                    @else
                                                        <span class="badge badge-secondary">عام</span>
                                                    @endif
                                                </td>
                                                <td>{{$quizze->teacher ? $quizze->teacher->name : "-"}}</td>
                                                <td>{{$quizze->grade ? $quizze->grade->Name : "-"}}</td>
                                                <td>{{$quizze->classroom ? $quizze->classroom->Name_Class : "-"}}</td>
                                                <td>{{$quizze->section ? $quizze->section->Name_Section : "-"}}</td>
                                                <td>
                                                    <a href="{{route('quizzes.edit',$quizze->id)}}"
                                                       class="btn btn-info btn-sm" role="button" aria-pressed="true"><i
                                                            class="fa fa-edit"></i></a>
                                                    <button type="button" class="btn btn-danger btn-sm"
                                                            data-toggle="modal"
                                                            data-target="#delete_exam{{ $quizze->id }}" title="حذف"><i
                                                            class="fa fa-trash"></i></button>
                                                    <a href="{{ route('teacher.quiz.builder', $quizze->id) }}" class="btn btn-info btn-sm" title="محرر متقدم"><i class="fas fa-tools"></i></a>
                                                    <a href="{{ route('questions.import.form', $quizze->id) }}" class="btn btn-success btn-sm" title="استيراد أسئلة من Excel"><i class="fas fa-file-excel"></i></a>
                                                    <a href="{{route('quizzes.show',$quizze->id)}}"
                                                       class="btn btn-warning btn-sm" title="عرض الاسئلة" role="button" aria-pressed="true"><i
                                                            class="fa fa-binoculars"></i></a>

                                                    <a href="{{route('student.quizze',$quizze->id)}}"
                                                       class="btn btn-primary btn-sm" title="عرض الطلاب المختبرين" role="button" aria-pressed="true"><i
                                                            class="fa fa-street-view"></i></a>

                                                    <a href="{{ route('teacher.quiz.attempts', $quizze->id) }}"
                                                       class="btn btn-secondary btn-sm" title="مراقبة المحاولات وسجل التدقيق"><i class="fas fa-tv"></i></a>
                                                    <a href="{{ route('teacher.quiz.analytics', $quizze->id) }}"
                                                       class="btn btn-purple btn-sm" style="background:#8b5cf6; color:#fff" title="تحليلات الأداء"><i class="fas fa-chart-bar"></i></a>
                                                    <a href="{{ route('teacher.quiz.export', $quizze->id) }}"
                                                       class="btn btn-light btn-sm" style="border:1px solid #cbd5e1" title="تصدير النتائج Excel/CSV"><i class="fas fa-download"></i></a>



                                                </td>
                                            </tr>

                                            <div class="modal fade" id="delete_exam{{$quizze->id}}" tabindex="-1"
                                                 role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <form action="{{route('quizzes.destroy',$quizze->id)}}" method="post">
                                                        {{method_field('delete')}}
                                                        {{csrf_field()}}
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 style="font-family: 'Cairo', sans-serif;"
                                                                    class="modal-title" id="exampleModalLabel">حذف اختبار</h5>
                                                                <button type="button" class="close" data-dismiss="modal"
                                                                        aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p> {{ trans('My_Classes_trans.Warning_Grade') }} {{$quizze->name}}</p>
                                                                <input type="hidden" name="id" value="{{$quizze->id}}">
                                                            </div>
                                                            <div class="modal-footer">
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary"
                                                                            data-dismiss="modal">{{ trans('My_Classes_trans.Close') }}</button>
                                                                    <button type="submit"
                                                                            class="btn btn-danger">{{ trans('My_Classes_trans.submit') }}</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
