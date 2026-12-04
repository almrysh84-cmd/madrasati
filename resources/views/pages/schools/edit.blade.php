@extends('layouts.master')
@section('title', 'تعديل مدرسة')
@section('PageTitle', 'تعديل بيانات المدرسة')
@section('content')
<div class="row">
    <div class="col-lg-8 offset-lg-2 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">
                <h4 class="card-title mb-4">تعديل: {{ $school->name }}</h4>

                @if(session('message'))<div class="alert alert-success">{{ session('message') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

                <form action="{{ route('schools.update', $school) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>اسم المدرسة <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $school->name) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>النطاق الفرعي (slug)</label>
                            <input type="text" name="slug" class="form-control" value="{{ old('slug', $school->slug) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>بريد المدرسة <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $school->email) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>نطاق مخصص</label>
                            <input type="text" name="domain" class="form-control" value="{{ old('domain', $school->domain) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>الهاتف</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $school->phone) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>العنوان</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address', $school->address) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>تغيير الشعار</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            @if($school->logo)<small>الحالي: <img src="{{ asset('storage/'.$school->logo) }}" style="width:40px;height:40px;border-radius:6px"></small>@endif
                        </div>
                        <div class="col-md-3 form-group">
                            <label>الخطة</label>
                            <select name="plan" class="form-control">
                                @foreach(['free','pro','enterprise'] as $p)
                                    <option value="{{ $p }}" @selected(old('plan', $school->plan)===$p)>{{ $p }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>الشعار النصي</label>
                            <input type="text" name="tagline" class="form-control" value="{{ old('tagline', is_array($school->settings)?($school->settings['tagline']??''):'') }}">
                        </div>
                    </div>
                    <div class="text-left">
                        <a href="{{ route('schools.index') }}" class="btn btn-secondary">إلغاء</a>
                        <button class="btn btn-success"><i class="fa fa-save"></i> حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
