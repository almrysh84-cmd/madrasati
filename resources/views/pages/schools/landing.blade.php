<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school->name }} — مدرستي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Cairo', sans-serif; min-height: 100vh;
               background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
               display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; border-radius: 16px; padding: 40px 32px;
                max-width: 560px; width: 100%; text-align: center;
                box-shadow: 0 20px 60px rgba(0,0,0,.25); }
        .logo { width: 96px; height: 96px; border-radius: 50%; object-fit: cover;
                margin: 0 auto 16px; background: #eef2f7; display: block; }
        .school-name { font-size: clamp(1.6rem, 5vw, 2.2rem); font-weight: 700; color: #1e3c72; margin-bottom: 6px; }
        .tagline { color: #6b7280; font-size: 1rem; margin-bottom: 24px; }
        .login-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-top: 8px; }
        .btn { display: block; padding: 14px 10px; border-radius: 10px; text-decoration: none;
               font-weight: 600; font-size: .95rem; transition: transform .15s, box-shadow .15s; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,.15); }
        .btn-admin   { background: #1e3c72; color: #fff; }
        .btn-teacher { background: #0d9488; color: #fff; }
        .btn-student { background: #7c3aed; color: #fff; }
        .btn-parent  { background: #db2777; color: #fff; }
        .link-box { margin-top: 24px; background: #f8fafc; border: 1px dashed #cbd5e1;
                    border-radius: 10px; padding: 12px; font-size: .85rem; color: #475569; word-break: break-all; }
        .footer { margin-top: 20px; font-size: .8rem; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="card">
        @if($school->logo)
            <img class="logo" src="{{ asset('storage/'.$school->logo) }}" alt="{{ $school->name }}">
        @else
            <div class="logo" style="display:flex;align-items:center;justify-content:center;font-size:2.4rem;color:#1e3c72;font-weight:700;">{{ mb_substr($school->name,0,1) }}</div>
        @endif

        <h1 class="school-name">{{ $school->name }}</h1>
        <p class="tagline">{{ $school->settings['tagline'] ?? 'نظام إدارة مدرسية متكامل' }}</p>

        @if(session('message'))
            <div style="background:#ecfdf5;color:#065f46;padding:10px;border-radius:8px;margin-bottom:16px;font-size:.9rem">{{ session('message') }}</div>
        @endif

        <div class="login-grid">
            <a class="btn btn-admin"   href="{{ $loginBase }}/admin">دخول الإدارة</a>
            <a class="btn btn-teacher" href="{{ $loginBase }}/teacher">دخول المعلم</a>
            <a class="btn btn-student" href="{{ $loginBase }}/student">دخول الطالب</a>
            <a class="btn btn-parent"  href="{{ $loginBase }}/parent">دخول ولي الأمر</a>
        </div>

        <div class="link-box">
            رابط المدرسة الخاص للمشاركة:<br>
            <strong>{{ $loginBase }}</strong>
        </div>

        <div class="footer">© {{ date('Y') }} {{ $school->name }} — منصة مدرستي</div>
    </div>
</body>
</html>
