@php
    // هوية المدرسة الحالية — نفس آلية auth.login (الاسم + الشعار فقط يتغيران).
    $school     = $school ?? null;
    $schoolName = $school?->name ?? 'منصة مور المدرسية';
    $schoolLogo = $school?->logo ? asset('storage/' . $school->logo) : asset('assets/images/mor-logo.jpg');
    $schoolTag  = is_array($school?->settings) ? ($school->settings['tagline'] ?? null) : null;
    $schoolTag  = $schoolTag ?? 'نظام إدارة مدارس متكامل';
    $slug       = $school?->slug ?? 'default';

    // أنواع الدخول الأربعة — مطابقة لترتيب بوابة المدرسة الافتراضية (auth.selection):
    // الطالب ← المعلم ← ولي الأمر ← الإدارة.
    $roles = [
        ['type' => 'student', 'title' => 'الطلاب',        'sub' => 'دروسك وواجباتك ودرجاتك',                  'icon' => 'fa-graduation-cap',  'color' => '#6d28d9', 'color2' => '#9333ea', 'accent' => '#ede9fe'],
        ['type' => 'teacher', 'title' => 'المعلمون',      'sub' => 'تابع طلابك، سجّل الدرجات والواجبات',       'icon' => 'fa-chalkboard-user', 'color' => '#1d4ed8', 'color2' => '#2563eb', 'accent' => '#dbeafe'],
        ['type' => 'parent',  'title' => 'أولياء الأمور', 'sub' => 'تابع تحصيل ابنك وحضوره ومستحقاته',         'icon' => 'fa-people-roof',     'color' => '#0f766e', 'color2' => '#0d9488', 'accent' => '#ccfbf1'],
        ['type' => 'admin',   'title' => 'الإدارة',       'sub' => 'تحكّم كامل في بيانات المدرسة والمستخدمين', 'icon' => 'fa-user-shield',     'color' => '#b45309', 'color2' => '#d97706', 'accent' => '#fef3c7'],
    ];
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>{{ $schoolName }} — بوابة الدخول</title>
    <link rel="shortcut icon" href="{{ $schoolLogo }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: #f1f5f9; position: relative; overflow-x: hidden; }
        .bg { position: fixed; inset: 0; z-index: 0; background:
            radial-gradient(circle at 15% 20%, #ede9fe 0%, transparent 40%),
            radial-gradient(circle at 85% 80%, #dbeafe 0%, transparent 45%),
            linear-gradient(160deg, #f8fafc 0%, #eef2ff 100%); }
        .blob { position: fixed; border-radius: 50%; filter: blur(40px); opacity: .35; z-index: 0; }
        .b1 { width: 280px; height: 280px; top: -60px; right: -40px; background: #2563eb; }
        .b2 { width: 220px; height: 220px; bottom: -50px; left: -30px; background: #6d28d9; }

        .card { position: relative; z-index: 2; width: 100%; max-width: 920px;
            display: grid; grid-template-columns: 1.05fr 1fr; border-radius: 28px; overflow: hidden;
            box-shadow: 0 30px 70px rgba(15,23,42,.18); background: #fff; min-height: 540px; }

        .brand { padding: 48px 40px; color: #fff; display: flex; flex-direction: column; justify-content: space-between;
            background: linear-gradient(155deg, #1e3c72, #2a5298); position: relative; overflow: hidden; }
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

        .roles-side { padding: 44px 40px; display: flex; flex-direction: column; justify-content: center; }
        .roles-side h2 { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .roles-side .hint { color: #64748b; font-size: .9rem; margin-bottom: 26px; }
        .role-cards { display: flex; flex-direction: column; gap: 14px; }
        .role-card { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border-radius: 16px;
            background: #f8fafc; border: 2px solid #e2e8f0; text-decoration: none; color: #0f172a;
            transition: .18s; position: relative; overflow: hidden; }
        .role-card::before { content: ''; position: absolute; right: 0; top: 0; bottom: 0; width: 6px;
            background: linear-gradient(var(--c1), var(--c2)); }
        .role-card:hover { transform: translateY(-2px); box-shadow: 0 12px 24px -10px rgba(15,23,42,.25); border-color: var(--c1); }
        .role-card .ic { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
            background: var(--accent); color: var(--c1); font-size: 1.3rem; flex-shrink: 0; }
        .role-card .txt { flex: 1; }
        .role-card .txt .t { font-weight: 800; font-size: 1.05rem; }
        .role-card .txt .s { font-size: .82rem; color: #64748b; }
        .role-card .arrow { color: #94a3b8; font-size: 1.1rem; }

        .home-link { display: block; margin-top: 22px; text-align: center; font-size: .86rem; color: #64748b; text-decoration: none; }
        .home-link:hover { color: #1e3c72; }

        @media (max-width: 760px) {
            .card { grid-template-columns: 1fr; max-width: 460px; }
            .brand { padding: 32px 28px; min-height: auto; }
            .hero h1 { font-size: 1.6rem; }
            .hero .big-icon { font-size: 3rem; }
            .roles-side { padding: 30px 24px; }
        }
    </style>
</head>
<body>
    <div class="bg"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>

    <div class="card">
        {{-- لوحة الهوية (نفس auth.login) --}}
        <aside class="brand">
            <div class="logo-wrap">
                <img src="{{ $schoolLogo }}" alt="شعار المدرسة">
                <div>
                    <div class="school-name">{{ $schoolName }}</div>
                    <div class="school-tag">{{ $schoolTag }}</div>
                </div>
            </div>

            <div class="hero">
                <div class="big-icon"><i class="fa-solid fa-school"></i></div>
                <div class="role-badge"><i class="fa-solid fa-circle-check"></i> بوابة المدرسة</div>
                <h1>أهلاً بك في {{ $schoolName }}</h1>
                <p>اختر نوع حسابك للدخول إلى نظام إدارة المدرسة. كل بياناتك محمية ومخصصة لمدرستك.</p>
            </div>

            <div class="features">
                <div><i class="fa-solid fa-shield-halved"></i> بيانات محمية</div>
                <div><i class="fa-solid fa-bolt"></i> وصول سريع</div>
                <div><i class="fa-solid fa-mobile-screen"></i> يعمل على الجوال</div>
            </div>
        </aside>

        {{-- لوحة اختيار نوع الدخول --}}
        <section class="roles-side">
            <h2>بوابة الدخول</h2>
            <p class="hint">اختر نوع حسابك للمتابعة إلى {{ $schoolName }}</p>

            <div class="role-cards">
                @foreach ($roles as $r)
                    <a href="{{ route('schools.login', ['slug' => $slug, 'type' => $r['type']]) }}"
                       class="role-card" style="--c1: {{ $r['color'] }}; --c2: {{ $r['color2'] }}; --accent: {{ $r['accent'] }};">
                        <div class="ic"><i class="fa-solid {{ $r['icon'] }}"></i></div>
                        <div class="txt">
                            <div class="t">{{ $r['title'] }}</div>
                            <div class="s">{{ $r['sub'] }}</div>
                        </div>
                        <div class="arrow"><i class="fa-solid fa-chevron-left"></i></div>
                    </a>
                @endforeach
            </div>

            {{-- عزل المدارس: لا منفذ «الصفحة الرئيسية للمنصة» هنا — هذه بوابة
                 المدرسة المستقلة، والقفز إلى / يكشف المدرسة الافتراضية من رابط
                 مدرسة أخرى. نُظهر تأكيد الاستقلال فقط. --}}
            <p class="home-link"><i class="fa-solid fa-shield-halved"></i> بوابة {{ $schoolName }} المستقلة</p>
        </section>
    </div>
</body>
</html>
