<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تغيير كلمة المرور</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600&display=swap" rel="stylesheet">
    <style>body{font-family:'Cairo',sans-serif;background:#f5f7fa}.card{max-width:480px;margin:60px auto}</style>
</head>
<body>
<div class="container">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h4 class="text-center mb-3">تغيير كلمة المرور</h4>
            <p class="text-muted text-center small">يجب تغيير كلمة المرور المؤقتة قبل المتابعة.</p>
            @if(session('message'))
                <div class="alert alert-info small">{{ session('message') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger small">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            <form method="POST" action="{{ route('password.change.update') }}">
                @csrf
                <div class="mb-2">
                    <input type="password" name="password" class="form-control" placeholder="كلمة المرور الجديدة" required minlength="8">
                </div>
                <div class="mb-3">
                    <input type="password" name="password_confirmation" class="form-control" placeholder="تأكيد كلمة المرور" required>
                </div>
                <button class="btn btn-primary w-100">تغيير ومتابعة</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
