@extends('layouts.app')

@section('content')
<div class="container mt-5" style="max-width:480px">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="text-center mb-3" style="font-family:'Cairo',sans-serif">تغيير كلمة المرور</h4>
            <p class="text-muted text-center small">يجب تغيير كلمة المرور المؤقتة قبل المتابعة.</p>
            @if(session('message'))
                <div class="alert alert-info small">{{ session('message') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger small">@foreach($errors->all() as $e)<div>{{$e}}</div>@endforeach</div>
            @endif
            <form method="POST" action="{{ route('password.change.update') }}">
                @csrf
                <div class="form-group mb-2">
                    <input type="password" name="password" class="form-control" placeholder="كلمة المرور الجديدة" required minlength="8">
                </div>
                <div class="form-group mb-3">
                    <input type="password" name="password_confirmation" class="form-control" placeholder="تأكيد كلمة المرور" required>
                </div>
                <button class="btn btn-primary btn-block">تغيير ومتابعة</button>
            </form>
        </div>
    </div>
</div>
@endsection
