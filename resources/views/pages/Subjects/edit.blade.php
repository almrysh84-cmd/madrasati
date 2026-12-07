@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    اضافة مادة دراسية
@stop
@endsection
@section('page-header')
<!-- breadcrumb -->
@section('PageTitle')
    اضافة مادة دراسية
@stop
<!-- breadcrumb -->
@endsection
@section('content')
<!-- row -->
<div class="row">
    <div class="col-md-12 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">

                @if (session()->has('error'))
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
                        <form action="{{ route('subjects.update', 'test') }}" method="post" autocomplete="off">
                            {{ method_field('patch') }}
                            @csrf
                            <div class="form-row">
                                <div class="col">
                                    <label for="title">اسم المادة باللغة العربية</label>
                                    <input type="text" name="Name_ar"
                                        value="{{ $subject->getTranslation('name', 'ar') }}" class="form-control">
                                    <input type="hidden" name="id" value="{{ $subject->id }}">
                                </div>
                                <div class="col">
                                    <label for="title">اسم المادة باللغة الانجليزية</label>
                                    <input type="text" name="Name_en"
                                        value="{{ $subject->getTranslation('name', 'en') }}" class="form-control">
                                </div>
                            </div>
                            <br>

                            <div class="form-row">
                                <div class="form-group col">
                                    <label for="inputState">المرحلة الدراسية</label>
                                    <select class="custom-select my-1 mr-sm-2" name="Grade_id">
                                        <option selected disabled>{{ trans('Parent_trans.Choose') }}...</option>
                                        @foreach ($grades as $grade)
                                            <option value="{{ $grade->id }}"
                                                {{ $grade->id == $subject->grade_id ? 'selected' : '' }}>
                                                {{ $grade->Name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col">
                                    <label for="inputState">الصف الدراسي</label>
                                    <select name="Class_id" class="custom-select">
                                        <option value="{{ $subject->classroom?->id }}">
                                            {{ $subject->classroom ? $subject->classroom->Name_Class : "-" }}
                                        </option>
                                    </select>
                                </div>

                                <div class="form-group col">
                                    <label for="section_id">القسم <small class="text-muted">(للثانوي علمي/أدبي)</small></label>
                                    <select name="section_id" class="custom-select">
                                        <option value="" {{ $subject->section_id ? '' : 'selected' }}>— عام (بلا قسم) —</option>
                                        @foreach ($sections as $sec)
                                            <option value="{{ $sec->id }}"
                                                {{ $sec->id == $subject->section_id ? 'selected' : '' }}>
                                                {{ $sec->Name_Section }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col">
                                    <label for="term">الفصل الدراسي</label>
                                    <select name="term" class="custom-select">
                                        <option value="1" {{ $subject->term == 1 ? 'selected' : '' }}>الفصل الأول</option>
                                        <option value="2" {{ $subject->term == 2 ? 'selected' : '' }}>الفصل الثاني</option>
                                    </select>
                                </div>

                                <div class="form-group col">
                                    <label for="inputState">اسم المعلم</label>
                                    <select class="custom-select my-1 mr-sm-2" name="teacher_id">
                                        <option selected disabled>{{ trans('Parent_trans.Choose') }}...</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}"
                                                {{ $teacher->id == $subject->teacher_id ? 'selected' : '' }}>
                                                {{ $teacher->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col d-flex align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                                            {{ $subject->is_active ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            مادة مفعّلة <small class="text-muted">(المعطّلة لا تظهر في الإسناد/الرصد)</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <button class="btn btn-success btn-sm nextBtn btn-lg pull-right" type="submit">حفظ
                                البيانات
                            </button>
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
    var ph = "{{ trans('Parent_trans.Choose') }}";
    $(document).ready(function() {
        // المرحلة → الصفوف
        $('select[name="Grade_id"]').on('change', function() {
            var Grade_id = $(this).val();
            if (Grade_id) {
                $.getJSON("{{ URL::to('classes') }}/" + Grade_id, function(data) {
                    $('select[name="Class_id"]').empty().append('<option selected disabled>'+ph+'...</option>');
                    $.each(data, function(key, value) {
                        $('select[name="Class_id"]').append('<option value="' + key + '">' + value + '</option>');
                    });
                    // أعد ضبط الأقسام
                    $('select[name="section_id"]').empty().append('<option value="" selected>— عام (بلا قسم) —</option>');
                });
            }
        });

        // الصف → الأقسام
        $('select[name="Class_id"]').on('change', function() {
            var cid = $(this).val();
            $('select[name="section_id"]').empty().append('<option value="" selected>— عام (بلا قسم) —</option>');
            if (cid) {
                $.getJSON("{{ URL::to('Get_Sections') }}/" + cid, function(data) {
                    $.each(data, function(key, value) {
                        $('select[name="section_id"]').append('<option value="' + key + '">' + value + '</option>');
                    });
                });
            }
        });
    });
</script>
@endsection
