@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    تعديل اختبار {{$quizz->name}}
@stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
@section('PageTitle')
    تعديل اختبار {{$quizz->name}}
@stop
<!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">

                    @if(session()->has('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>{{ session()->get('error') }}</strong>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    <div class="col-xs-12">
                        <div class="col-md-12">
                            <br>
                            <form action="{{route('quizzes.update','test')}}" method="post">
                                @csrf
                                @method('PUT')
                                <div class="form-row">

                                    <div class="col">
                                        <label for="title">اسم الاختبار باللغة العربية</label>
                                        <input type="text" name="Name_ar" value="{{$quizz->getTranslation('name','ar')}}" class="form-control">
                                        <input type="hidden" name="id" value="{{$quizz->id}}">
                                    </div>

                                    <div class="col">
                                        <label for="title">اسم الاختبار باللغة الانجليزية</label>
                                        <input type="text" name="Name_en" value="{{$quizz->getTranslation('name','en')}}" class="form-control">
                                    </div>
                                </div>
                                <br>

                                <div class="form-row">

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Grade_id">المادة الدراسية : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="subject_id">
                                                @foreach($subjects as $subject)
                                                    <option value="{{ $subject->id }}" {{$subject->id == $quizz->subject_id ? "selected":""}}>{{ $subject->full_label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                </div>

                                <div class="form-row">

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Grade_id">{{trans('Students_trans.Grade')}} : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="Grade_id">
                                                @foreach($grades as $grade)
                                                    <option  value="{{ $grade->id }}" {{$grade->id == $quizz->grade_id ? "selected":""}}>{{ $grade->Name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Classroom_id">{{trans('Students_trans.classrooms')}} : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="Classroom_id">
                                                <option value="{{$quizz->classroom_id}}">{{$quizz->classroom ? $quizz->classroom->Name_Class : "-"}}</option>                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="section_id">{{trans('Students_trans.section')}} : </label>
                                            <select class="custom-select mr-sm-2" name="section_id">
                                                <option value="{{$quizz->section_id}}">{{$quizz->section ? $quizz->section->Name_Section : "-"}}</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="question_time_seconds">
                                                مدة السؤال بالثواني :
                                                <i class="fas fa-stopwatch text-info" title="يُعرض كل سؤال منفرداً بمؤقّت، وعند انتهاء وقته ينتقل تلقائياً للسؤال التالي"></i>
                                            </label>
                                            <input type="number" name="question_time_seconds" id="question_time_seconds"
                                                   class="form-control" min="5" max="600" step="1"
                                                   value="{{$quizz->question_time_seconds}}"
                                                   placeholder="مثال: 60 (اتركه فارغاً = بلا مؤقّت)">
                                            <small class="text-muted">من 5 إلى 600 ثانية لكل سؤال — الفارغ يعني عرض كل الأسئلة بلا مؤقّت.</small>
                                        </div>
                                    </div>
                                </div><br>

                                @include('pages.Teachers.dashboard.Quizzes._settings_card')

                                <button class="btn btn-success btn-sm nextBtn btn-lg pull-right" type="submit">تاكيد البيانات</button>
                            </form>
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
    <script>
        $(document).ready(function () {
            // المعرّفات المسموحة للمعلم (من أقسامه المسندة) لفلترة نتائج AJAX
            var allowedClassroomIds = @json($allowedClassroomIds ?? []);
            var allowedSectionIds   = @json($allowedSectionIds   ?? []);
            function allowed(set, id) { return !set.length || set.indexOf(parseInt(id)) !== -1; }

            // AJAX: الصفوف عند تغيير المرحلة (مقيّدة بصفوف المعلم فقط).
            // stopImmediatePropagation يمنع معالج footer-scripts العام غير المفلتر
            // (كان السكربت السابق هنا يملأ select[name="Class_id"] غير الموجود أصلاً).
            $('select[name="Grade_id"]').on('change', function (e) {
                e.stopImmediatePropagation();
                var Grade_id = $(this).val();
                if (Grade_id) {
                    $.ajax({
                        url: "{{ URL::to('Get_classrooms') }}/" + Grade_id,
                        type: "GET",
                        dataType: "json",
                        success: function (data) {
                            $('select[name="Classroom_id"]').empty();
                            $.each(data, function (key, value) {
                                if (allowed(allowedClassroomIds, key)) {
                                    $('select[name="Classroom_id"]').append('<option value="' + key + '">' + value + '</option>');
                                }
                            });
                        },
                    });
                }
            });

            // AJAX: الأقسام عند تغيير الصف (مقيّدة بأقسام المعلم فقط)
            $('select[name="Classroom_id"]').on('change', function (e) {
                e.stopImmediatePropagation();
                var Classroom_id = $(this).val();
                if (Classroom_id) {
                    $.ajax({
                        url: "{{ URL::to('Get_Sections') }}/" + Classroom_id,
                        type: "GET",
                        dataType: "json",
                        success: function (data) {
                            var $s = $('select[name="section_id"]');
                            $s.empty();
                            $s.append('<option value="" selected disabled>القسم (اختياري)...</option>');
                            var shown = 0;
                            $.each(data, function (key, value) {
                                if (allowed(allowedSectionIds, key)) {
                                    $s.append('<option value="' + key + '">' + value + '</option>');
                                    shown++;
                                }
                            });
                            if (!shown) {
                                $s.append('<option value="" disabled>لا توجد أقسام مسندة لك في هذا الصف</option>');
                            }
                        },
                    });
                } else {
                    $('select[name="section_id"]').empty().append('<option value="" selected disabled>القسم (اختياري)...</option>');
                }
            });
        });
    </script>
@endsection
