@extends('layouts.master')
@section('title', 'تعديل حساب')
@section('PageTitle', 'تعديل الحساب والصلاحيات')
@section('content')
<div class="row">
    <div class="col-lg-7 offset-lg-2 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">
                <h4 class="card-title mb-4">تعديل: {{ $user->name }}</h4>
                @if(session('message'))<div class="alert alert-info">{{ session('message') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

                <form action="{{ route('users.update', $user) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="form-group"><label>الاسم <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                    <div class="form-group"><label>البريد <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>الدور (الصلاحية) <span class="text-danger">*</span></label>
                            <select name="role" id="role" class="form-control">
                                @foreach($roles as $r=>$lbl)<option value="{{ $r }}" @selected(old('role', $user->role)==$r)>{{ $lbl }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group" id="school-field">
                            <label>المدرسة</label>
                            <select name="tenant_id" class="form-control">
                                <option value="">— اختر المدرسة —</option>
                                @foreach($schools as $id=>$nm)<option value="{{ $id }}" @selected(old('tenant_id', $user->tenant_id)==$id)>{{ $nm }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div id="permissions-field" class="form-group">
                        <label><i class="fas fa-shield-alt text-info"></i> الصلاحيات التفصيلية</label>
                        <p class="text-muted small">حدد الوحدات التي يصل إليها هذا المستخدم. فارغ = صلاحيات كاملة (افتراضي). مدير العام (super_admin) يتجاوز هذا الفحص.</p>
                        <div class="row">
                            @php
                                $userPerms = old('permissions', $user->permissions ?? []);
                                // null = صلاحيات كاملة → علّم الكل افتراضياً للعرض.
                                if (!is_array($userPerms) && $user->permissions === null) {
                                    $userPerms = array_keys($permissions);
                                }
                            @endphp
                            @foreach($permissions as $key=>$label)
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-check">
                                        <input type="checkbox" name="permissions[]" value="{{ $key }}" id="perm_{{ $key }}" class="form-check-input"
                                            @if(in_array($key, $userPerms ?? [])) checked @endif>
                                        <label for="perm_{{ $key }}" class="form-check-label">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-2">
                            <button type="button" class="btn btn-link btn-sm" onclick="document.querySelectorAll('#permissions-field input[type=checkbox]').forEach(c=>c.checked=true);">تحديد الكل</button>
                            <button type="button" class="btn btn-link btn-sm" onclick="document.querySelectorAll('#permissions-field input[type=checkbox]').forEach(c=>c.checked=false);">إلغاء الكل</button>
                        </div>
                    </div>
                    <div class="text-left">
                        <a href="{{ route('users.index') }}" class="btn btn-secondary">إلغاء</a>
                        <button class="btn btn-success"><i class="fa fa-save"></i> حفظ التغييرات</button>
                    </div>
                </form>

                <hr>
                <h6>إعادة تعيين كلمة المرور</h6>
                <form action="{{ route('users.password', $user) }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group"><input type="password" name="password" class="form-control" placeholder="كلمة المرور الجديدة" required></div>
                        <div class="col-md-6 form-group"><input type="password" name="password_confirmation" class="form-control" placeholder="تأكيد" required></div>
                    </div>
                    <button class="btn btn-warning btn-sm"><i class="fa fa-key"></i> تعيين كلمة مرور جديدة</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('role').addEventListener('change', function(){
    var su = (this.value === 'super_admin');
    document.getElementById('school-field').style.display = su ? 'none' : 'block';
    document.getElementById('permissions-field').style.display = su ? 'none' : 'block';
});
window.addEventListener('DOMContentLoaded', function(){
    if(document.getElementById('role').value === 'super_admin'){
        document.getElementById('school-field').style.display='none';
        document.getElementById('permissions-field').style.display='none';
    }
});
</script>
@endsection
