@extends('layouts.master')
@section('title', 'إضافة مدرسة')
@section('PageTitle', 'إضافة مدرسة جديدة')
@section('content')
<div class="row">
    <div class="col-lg-8 offset-lg-2 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">
                <h4 class="card-title mb-4">بيانات المدرسة</h4>

                @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

                <form action="{{ route('schools.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>اسم المدرسة <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>النطاق الفرعي (slug)</label>
                            <input type="text" name="slug" class="form-control" value="{{ old('slug') }}" placeholder="مثال: nour — سيصبح nour.madrasati.app">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>بريد المدرسة <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>نطاق مخصص (اختياري)</label>
                            <input type="text" name="domain" class="form-control" value="{{ old('domain') }}" placeholder="school.com">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>الهاتف</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>العنوان</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>شعار المدرسة</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>الخطة</label>
                            <select name="plan" class="form-control">
                                <option value="free">free</option>
                                <option value="pro">pro</option>
                                <option value="enterprise">enterprise</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>الشعار النصي</label>
                            <input type="text" name="tagline" class="form-control" value="{{ old('tagline') }}" placeholder="نظام إدارة مدرسية متكامل">
                        </div>
                    </div>

                    <hr>
                    <h5 class="mt-3">حساب مدير المدرسة (اختياري)</h5>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>اسم المدير</label>
                            <input type="text" name="admin_name" class="form-control" value="{{ old('admin_name') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>بريد المدير</label>
                            <input type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>كلمة المرور</label>
                            <input type="text" name="admin_password" class="form-control" value="{{ old('admin_password') }}" placeholder="افتراضي: 12345678">
                        </div>
                    </div>

                    <div class="text-left">
                        <a href="{{ route('schools.index') }}" class="btn btn-secondary">إلغاء</a>
                        <button class="btn btn-success"><i class="fa fa-save"></i> حفظ المدرسة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
