@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    اضافة اختبار جديد
@stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
@section('PageTitle')
    اضافة اختبار جديد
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
                            <form action="{{route('quizzes.store')}}" method="post" autocomplete="off">
                                @csrf

                                <div class="form-row">
                                    <div class="col">
                                        <label for="title">اسم الاختبار باللغة العربية</label>
                                        <input type="text" name="Name_ar" class="form-control">
                                    </div>

                                    <div class="col">
                                        <label for="title">اسم الاختبار باللغة الانجليزية</label>
                                        <input type="text" name="Name_en" class="form-control">
                                    </div>
                                </div>
                                <br>

                                <div class="form-row">

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Grade_id">المادة الدراسية : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="subject_id">
                                                <option selected disabled>حدد المادة الدراسية...</option>
                                                @foreach($subjects as $subject)
                                                    <option  value="{{ $subject->id }}">{{ $subject->full_label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="exam_type">نوع الاختبار : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="exam_type" required>
                                                <option value="monthly" selected>اختبار شهري</option>
                                                <option value="compensatory">اختبار تعويضي</option>
                                                <option value="activities">أنشطة / تقويم</option>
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
                                                   placeholder="مثال: 60 (اتركه فارغاً = بلا مؤقّت)">
                                            <small class="text-muted">من 5 إلى 600 ثانية لكل سؤال — الفارغ يعني عرض كل الأسئلة بلا مؤقّت.</small>
                                        </div>
                                    </div>

                                </div>

                                <div class="form-row">

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Grade_id">{{trans('Students_trans.Grade')}} : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="Grade_id">
                                                <option selected disabled>{{trans('Parent_trans.Choose')}}...</option>
                                                @foreach($grades as $grade)
                                                    <option  value="{{ $grade->id }}">{{ $grade->Name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="Classroom_id">{{trans('Students_trans.classrooms')}} : <span class="text-danger">*</span></label>
                                            <select class="custom-select mr-sm-2" name="Classroom_id">

                                            </select>
                                        </div>
                                    </div>

                                    <div class="col">
                                        <div class="form-group">
                                            <label for="section_id">{{trans('Students_trans.section')}} : </label>
                                            <select class="custom-select mr-sm-2" name="section_id">

                                            </select>
                                        </div>
                                    </div>

                                </div>

                                @include('pages.Teachers.dashboard.Quizzes._settings_card')

                                <button class="btn btn-success btn-sm nextBtn btn-lg pull-right" type="submit">حفظ البيانات</button>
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

            // AJAX: الصفوف عند اختيار المرحلة (مقيّدة بصفوف المعلم فقط).
            // stopImmediatePropagation يمنع معالج footer-scripts العام غير المفلتر.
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
                } else {
                    $('select[name="Classroom_id"]').empty();
                }
            });

            // AJAX: الأقسام عند اختيار الصف (مقيّدة بأقسام المعلم فقط)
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
