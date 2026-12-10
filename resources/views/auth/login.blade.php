@php
    // هوية المدرسة الحالية (tenant) — تظهر الشعار والاسم تلقائياً
    $school = \App\Models\Tenant::where('is_active', true)->find(session('tenant_id')) ?? \App\Models\Tenant::first();
    $schoolName = $school?->name ?? 'منصة مور المدرسية';
    $schoolLogo = $school?->logo ? asset('storage/' . $school->logo) : asset('assets/images/mor-logo.jpg');
    $schoolTag  = is_array($school?->settings) ? ($school->settings['tagline'] ?? null) : null;
    $schoolTag  = $schoolTag ?? 'نظام إدارة مدارس متكامل';

    // أساس روابط تبديل نوع المستخدم: إن كنا في صفحة دخول مدرسة فرعية (slug≠default)
    // احفظ slug كي لا تُصفَّر الجلسة إلى الافتراضية عند تبديل التبويب. وإلا فالرابط العام.
    $loginBase = ($school && $school->slug && $school->slug !== 'default')
        ? '/' . $school->slug . '/login'
        : '/login';

    // تخصيص حسب نوع المستخدم
    $cfg = [
        'student' => ['title' => 'مرحباً أيها الطالب', 'sub' => 'سجّل دخولك لتصل إلى دروسك وواجباتك ودرجاتك', 'icon' => 'fa-graduation-cap', 'color' => '#6d28d9', 'color2' => '#9333ea', 'accent' => '#ede9fe'],
        'teacher' => ['title' => 'أهلاً أستاذنا', 'sub' => 'تابع طلابك، سجّل الدرجات والمخالفات، وأنشئ الواجبات', 'icon' => 'fa-chalkboard-user', 'color' => '#1d4ed8', 'color2' => '#2563eb', 'accent' => '#dbeafe'],
        'parent'  => ['title' => 'أهلاً بك ولي الأمر', 'sub' => 'تابع تحصيل ابنك وحضوره ومستحقاته في مكان واحد', 'icon' => 'fa-people-roof', 'color' => '#0f766e', 'color2' => '#0d9488', 'accent' => '#ccfbf1'],
        'admin'   => ['title' => 'لوحة الإدارة', 'sub' => 'تحكّم كامل في بيانات المدرسة والمستخدمين', 'icon' => 'fa-user-shield', 'color' => '#b45309', 'color2' => '#d97706', 'accent' => '#fef3c7'],
    ][$type ?? 'student'];
    $flashMsg = session('message');
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>{{ $cfg['title'] }} — {{ $schoolName }}</title>
    <link rel="shortcut icon" href="{{ $schoolLogo }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        :root { --c1: {{ $cfg['color'] }}; --c2: {{ $cfg['color2'] }}; --accent: {{ $cfg['accent'] }}; }
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: #f1f5f9; position: relative; overflow-x: hidden; }
        .bg { position: fixed; inset: 0; z-index: 0; background:
            radial-gradient(circle at 15% 20%, var(--accent) 0%, transparent 40%),
            radial-gradient(circle at 85% 80%, var(--accent) 0%, transparent 45%),
            linear-gradient(160deg, #f8fafc 0%, #eef2ff 100%); }
        .blob { position: fixed; border-radius: 50%; filter: blur(40px); opacity: .35; z-index: 0; }
        .b1 { width: 280px; height: 280px; top: -60px; right: -40px; background: var(--c2); }
        .b2 { width: 220px; height: 220px; bottom: -50px; left: -30px; background: var(--c1); }

        .card { position: relative; z-index: 2; width: 100%; max-width: 920px;
            display: grid; grid-template-columns: 1.05fr 1fr; border-radius: 28px; overflow: hidden;
            box-shadow: 0 30px 70px rgba(15,23,42,.18); background: #fff; min-height: 540px; }

        .brand { padding: 48px 40px; color: #fff; display: flex; flex-direction: column; justify-content: space-between;
            background: linear-gradient(155deg, var(--c1), var(--c2)); position: relative; overflow: hidden; }
        .brand::after { content: ''; position: absolute; width: 320px; height: 320px; border-radius: 50%;
            background: rgba(255,255,255,.08); bottom: -120px; left: -100px; }
        .brand .logo-wrap { display: flex; align-items: center; gap: 14px; }
        .brand .logo-wrap img { width: 58px; height: 58px; border-radius: 14px; object-fit: cover; background: #fff; padding: 6px; box-shadow: 0 6px 18px rgba(0,0,0,.18); }
        .brand .school-name { font-size: 1.35rem; font-weight: 800; line-height: 1.3; }
        .brand .school-tag { font-size: .85rem; opacity: .85; margin-top: 2px; }
        .hero { position: relative; z-index: 1; }
        .hero .role-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,.18);
            padding: 7px 16px; border-radius: 999px; font-size: .82rem; font-weight: 700; backdrop-filter: blur(6px); margin-bottom: 18px; }
        .hero h1 { font-size: 2rem; font-weight: 900; line-height: 1.25; margin-bottom: 12px; }
        .hero p { font-size: 1.02rem; opacity: .92; line-height: 1.7; max-width: 360px; }
        .hero .big-icon { font-size: 4rem; margin-bottom: 18px; opacity: .95; }
        .brand .features { display: flex; gap: 22px; flex-wrap: wrap; position: relative; z-index: 1; }
        .brand .features div { font-size: .8rem; opacity: .9; display: flex; align-items: center; gap: 6px; }
        .brand .features i { font-size: .95rem; }

        .form-side { padding: 44px 40px; display: flex; flex-direction: column; justify-content: center; }
        .form-side h2 { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .form-side .hint { color: #64748b; font-size: .9rem; margin-bottom: 26px; }

        .field { position: relative; margin-bottom: 18px; }
        .field > i { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: var(--c1); font-size: 1rem; }
        .field input { width: 100%; padding: 15px 46px 15px 16px; border: 2px solid #e2e8f0; border-radius: 14px;
            font-size: 1rem; font-weight: 600; color: #0f172a; background: #f8fafc; transition: .18s; outline: none; }
        .field input:focus { border-color: var(--c1); background: #fff; box-shadow: 0 0 0 4px var(--accent); }
        .field input::placeholder { color: #94a3b8; font-weight: 500; }

        .submit-btn { width: 100%; padding: 16px; border: none; border-radius: 14px; font-size: 1.08rem; font-weight: 800;
            color: #fff; cursor: pointer; background: linear-gradient(135deg, var(--c1), var(--c2));
            box-shadow: 0 12px 24px -8px var(--c2); transition: .2s; display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 6px; }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 16px 30px -8px var(--c2); }
        .submit-btn:active { transform: translateY(0); }
        .submit-btn i { font-size: 1.1rem; }

        .alt { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; font-size: .86rem; }
        .alt a { color: var(--c1); font-weight: 700; text-decoration: none; }
        .alt a:hover { text-decoration: underline; }

        .roles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 26px; }
        .roles a { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 14px 6px; border-radius: 14px;
            background: #f8fafc; border: 2px solid #e2e8f0; text-decoration: none; color: #475569; font-size: .82rem; font-weight: 700; transition: .18s; }
        .roles a i { font-size: 1.25rem; }
        .roles a:hover { border-color: var(--c1); color: var(--c1); background: var(--accent); transform: translateY(-2px); }
        .roles a.active { border-color: var(--c1); color: var(--c1); background: var(--accent); }

        .alert { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 12px 16px; border-radius: 12px;
            font-size: .9rem; font-weight: 600; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .err { color: #dc2626; font-size: .8rem; margin-top: 5px; font-weight: 600; }

        @media (max-width: 760px) {
            .card { grid-template-columns: 1fr; max-width: 460px; }
            .brand { padding: 32px 28px; min-height: auto; }
            .hero h1 { font-size: 1.6rem; }
            .hero .big-icon { font-size: 3rem; }
            .form-side { padding: 30px 24px; }
            .roles { grid-template-columns: repeat(4, 1fr); }
        }
    </style>
</head>
<body>
    <div class="bg"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>

    <div class="card">
        {{-- لوحة الهوية --}}
        <aside class="brand">
            <div class="logo-wrap">
                <img src="{{ $schoolLogo }}" alt="شعار المدرسة">
                <div>
                    <div class="school-name">{{ $schoolName }}</div>
                    <div class="school-tag">{{ $schoolTag }}</div>
                </div>
            </div>

            <div class="hero">
                <div class="big-icon"><i class="fa-solid {{ $cfg['icon'] }}"></i></div>
                <div class="role-badge"><i class="fa-solid fa-circle-check"></i> دخول آمن</div>
                <h1>{{ $cfg['title'] }}!</h1>
                <p>{{ $cfg['sub'] }}</p>
            </div>

            <div class="features">
                <div><i class="fa-solid fa-shield-halved"></i> بيانات محمية</div>
                <div><i class="fa-solid fa-bolt"></i> وصول سريع</div>
                <div><i class="fa-solid fa-mobile-screen"></i> يعمل على الجوال</div>
            </div>
        </aside>

        {{-- لوحة النموذج --}}
        <section class="form-side">
            <h2>تسجيل الدخول</h2>
            <p class="hint">أدخل بريدك وكلمة المرور للمتابعة</p>

            @if ($flashMsg)
                <div class="alert"><i class="fa-solid fa-triangle-exclamation"></i> {{ $flashMsg }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">

                <div class="field">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="text" name="email" placeholder="اسم الدخول أو البريد الإلكتروني"
                           value="{{ old('email') }}" required autofocus>
                </div>

                <div class="field">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="كلمة المرور" required>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    دخول
                </button>

                <div class="alt">
                    <a href="/login/admin"><i class="fa-solid fa-key"></i> نسيت كلمة المرور؟</a>
                    {{-- عزل المدارس: زر «الصفحة الرئيسية» يبقى ضمن مدرسة المستخدم.
                         إن كان الدخول من رابط مدرسة فرعية (slug≠default) يُعاد إلى
                         صفحتها /{slug}، ولا يُسمح بالقفز إلى / (المدرسة الافتراضية)
                         من رابط مدرسة أخرى. --}}
                    @php
                        $homeUrl = ($school && $school->slug && $school->slug !== 'default')
                            ? url('/' . $school->slug)
                            : url('/');
                    @endphp
                    <a href="{{ $homeUrl }}"><i class="fa-solid fa-house"></i> الصفحة الرئيسية</a>
                </div>
            </form>

            {{-- أزرار تبديل نوع المستخدم --}}
            <div class="roles">
                <a href="{{ $loginBase }}/student" class="{{ $type === 'student' ? 'active' : '' }}">
                    <i class="fa-solid fa-graduation-cap"></i><span>طالب</span>
                </a>
                <a href="{{ $loginBase }}/teacher" class="{{ $type === 'teacher' ? 'active' : '' }}">
                    <i class="fa-solid fa-chalkboard-user"></i><span>معلم</span>
                </a>
                <a href="{{ $loginBase }}/parent" class="{{ $type === 'parent' ? 'active' : '' }}">
                    <i class="fa-solid fa-people-roof"></i><span>ولي أمر</span>
                </a>
                <a href="{{ $loginBase }}/admin" class="{{ $type === 'admin' ? 'active' : '' }}">
                    <i class="fa-solid fa-user-shield"></i><span>إدارة</span>
                </a>
            </div>
        </section>
    </div>
</body>
</html>
