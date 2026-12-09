<!--=================================
header start-->
@php
    // عزل المدارس: رابط الشعار يتبع دور المستخدم المسجّل — طالب/معلم/ولي أمر
    // يذهبون للوحاتهم (وليس /dashboard الخاص بالإدارة الذي يقذفهم لصفحة الدخول).
    $logoGuard = 'web';
    foreach (['student', 'teacher', 'parent', 'web'] as $g) {
        if (auth($g)->check()) { $logoGuard = $g; break; }
    }
    $homeUrl = match ($logoGuard) {
        'teacher' => route('dashboard.teachers'),
        'student' => route('dashboard.Students'),
        'parent'  => route('dashboard.parents'),
        default   => url('/dashboard'),
    };
@endphp
<nav class="admin-header navbar navbar-default col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <!-- logo -->
    <div class="text-left navbar-brand-wrapper">
        <a class="navbar-brand brand-logo" href="{{ $homeUrl }}"><img
                src="{{ URL::asset('assets/images/logo-dark.png') }}" alt=""></a>
        <a class="navbar-brand brand-logo-mini" href="{{ $homeUrl }}"><img
                src="{{ URL::asset('assets/images/logo-icon-dark.png') }}" alt=""></a>


    </div>

    @php
        // تحديد الحارس النشط + روابط سريعة/ملف شخصي ذات فائدة لكل دور
        // (بدل روابط القالب الميتة New Task / Add Orders / Projects ...).
        // تُعرَّف هنا (أعلى الملف) لتكون متاحة لكل من التبويب الأيسر (البحث)
        // والتبويب الأيمن (الروابط السريعة + قائمة المستخدم).
        $activeGuard = 'web';
        foreach (['student', 'teacher', 'parent', 'web'] as $g) {
            if (auth($g)->check()) { $activeGuard = $g; break; }
        }
        $quickLinks = match ($activeGuard) {
            'web' => [
                ['route' => 'Students.create',     'icon' => 'ti-plus',         'color' => 'primary', 'label' => 'إضافة طالب'],
                ['route' => 'Teachers.create',     'icon' => 'ti-user',         'color' => 'success', 'label' => 'إضافة معلم'],
                ['route' => 'announcements.index', 'icon' => 'ti-announcement', 'color' => 'warning', 'label' => 'الإعلانات'],
                ['route' => 'analytics.dashboard', 'icon' => 'ti-bar-chart',   'color' => 'danger',  'label' => 'التقارير'],
            ],
            'teacher' => [
                ['route' => 'grades.index',        'icon' => 'ti-write',        'color' => 'primary', 'label' => 'درجات الطلاب'],
                ['route' => 'attendance.report',   'icon' => 'ti-calendar',     'color' => 'success', 'label' => 'كشف الحضور'],
                ['route' => 'dashboard.teachers',  'icon' => 'ti-home',         'color' => 'warning', 'label' => 'لوحتي'],
                ['route' => 'grades.report',       'icon' => 'ti-bar-chart',    'color' => 'danger',  'label' => 'التقارير'],
            ],
            'student' => [
                ['route' => 'student.homework.index',    'icon' => 'ti-book',         'color' => 'primary', 'label' => 'واجباتي'],
                ['route' => 'student.subjects.index',    'icon' => 'ti-folder',       'color' => 'success', 'label' => 'موادي'],
                ['route' => 'student.announcements',     'icon' => 'ti-announcement', 'color' => 'warning', 'label' => 'الإعلانات'],
                ['route' => 'student.notifications.index','icon' => 'ti-bell',        'color' => 'danger',  'label' => 'إشعاراتي'],
            ],
            'parent' => [
                ['route' => 'sons.index',                'icon' => 'ti-child',        'color' => 'primary', 'label' => 'أبنائي'],
                ['route' => 'parent.messages.index',     'icon' => 'ti-email',        'color' => 'success', 'label' => 'الرسائل'],
                ['route' => 'parent.announcements',      'icon' => 'ti-announcement', 'color' => 'warning', 'label' => 'الإعلانات'],
                ['route' => 'parent.notifications.index','icon' => 'ti-bell',         'color' => 'danger',  'label' => 'إشعاراتي'],
            ],
        };
        $profileRoute = match ($activeGuard) {
            'teacher' => 'profile.show',
            'parent'  => 'profile.show.parent',
            'student' => 'profile-student.index',
            default   => 'notifications.preferences',
        };
        $notifRoute = match ($activeGuard) {
            'student' => 'student.notifications.index',
            'teacher' => 'teacher.notifications.index',
            'parent'  => 'parent.notifications.index',
            default   => 'notifications.index',
        };
        $announcementsRoute = match ($activeGuard) {
            'student' => 'student.announcements',
            'parent'  => 'parent.announcements',
            default   => 'announcements.index',
        };
        $dashboardRoute = match ($activeGuard) {
            'teacher' => 'dashboard.teachers',
            'student' => 'dashboard.Students',
            'parent'  => 'dashboard.parents',
            default   => 'dashboard',
        };
    @endphp

    <!-- Top bar left -->
    <ul class="nav navbar-nav mr-auto">
        <li class="nav-item">
            <a id="button-toggle" class="button-toggle-nav inline-block ml-20 pull-left" href="javascript:void(0);"><i
                    class="zmdi zmdi-menu ti-align-right"></i></a>
        </li>
        <li class="nav-item">
            @php
                $searchRoute = match ($activeGuard) {
                    'teacher' => 'grades.index',
                    'student' => 'student.homework.index',
                    'parent'  => 'sons.index',
                    default   => 'Students.index',
                };
                $searchPlaceholder = match ($activeGuard) {
                    'teacher' => 'بحث في الدرجات...',
                    'student' => 'بحث في الواجبات...',
                    'parent'  => 'بحث في الأبناء...',
                    default   => 'بحث عن طالب...',
                };
            @endphp
            <div class="search">
                <a class="search-btn not_click" href="javascript:void(0);"></a>
                <div class="search-box not-click">
                    <form method="GET" action="{{ route($searchRoute) }}">
                        <input type="text" class="not-click form-control" placeholder="{{ $searchPlaceholder }}" value="" name="search">
                        <button class="search-button" type="submit"> <i class="fa fa-search not-click"></i></button>
                    </form>
                </div>
            </div>
        </li>
    </ul>
    <!-- top bar right -->
    <ul class="nav navbar-nav ml-auto">

        {{-- مبدّل/عرض المدارس: super_admin يتنقل بين المدارس؛ غيره يرى مدرسته فقط. --}}
        @php $su = auth('web')->check() && (auth('web')->user()->role ?? '') === 'super_admin'; @endphp
        @if(auth('web')->check())
            <div class="btn-group mb-1 ml-2">
                @if($su)
                    <button type="button" class="btn btn-info btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-school"></i>
                        {{ optional(tenant())->name ?? 'بدون مدرسة' }}
                    </button>
                    <div class="dropdown-menu">
                        @foreach(\App\Models\Tenant::where('is_active', true)->orderBy('name')->get() as $t)
                            <a class="dropdown-item {{ optional(tenant())->id === $t->id ? 'active' : '' }}" href="{{ route('schools.switch', $t) }}">
                                <i class="fa fa-building"></i> {{ $t->name }}
                            </a>
                        @endforeach
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('schools.index') }}"><i class="fa fa-cog"></i> إدارة المدارس</a>
                    </div>
                @else
                    {{-- مدير المدرسة: اسم مدرسته فقط (ثابت، لا تنقّل). --}}
                    <span class="btn btn-light btn-sm" style="cursor: default;">
                        <i class="fa fa-school"></i>
                        {{ optional(tenant())->name ?? 'بدون مدرسة' }}
                    </span>
                @endif
            </div>
        @endif

        <div class="btn-group mb-1">
            <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-toggle="dropdown"
                aria-haspopup="true" aria-expanded="false">
                @if (App::getLocale() == 'ar')
                    {{ LaravelLocalization::getCurrentLocaleName() }}
                    <img src="{{ URL::asset('assets/images/flags/EG.png') }}" alt="">
                @else
                    {{ LaravelLocalization::getCurrentLocaleName() }}
                    <img src="{{ URL::asset('assets/images/flags/US.png') }}" alt="">
                @endif
            </button>
            <div class="dropdown-menu">
                @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <a class="dropdown-item" rel="alternate" hreflang="{{ $localeCode }}"
                        href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}">
                        {{ $properties['native'] }}
                    </a>
                @endforeach
            </div>
        </div>

        <li class="nav-item fullscreen">
            <a id="btnFullscreen" href="#" class="nav-link"><i class="ti-fullscreen"></i></a>
        </li>
        <li class="nav-item dropdown ">
            @php
                // الحصول على المستخدم المصادق عليه حسب الحارس النشط
                $notifUser = null;
                foreach (['web', 'student', 'teacher', 'parent'] as $guard) {
                    if (auth($guard)->check()) {
                        $notifUser = auth($guard)->user();
                        break;
                    }
                }
                $unreadNotifications = $notifUser ? $notifUser->unreadNotifications->take(5) : collect([]);
                $unreadCount = $notifUser ? $notifUser->unreadNotifications->count() : 0;
            @endphp
            <a class="nav-link top-nav" data-toggle="dropdown" href="#" role="button" aria-haspopup="true"
                aria-expanded="false">
                <i class="ti-bell"></i>
                @if($unreadCount > 0)
                <span class="badge badge-danger notification-status">{{ $unreadCount }}</span>
                @endif
            </a>
            <div class="dropdown-menu dropdown-menu-right dropdown-big dropdown-notifications">
                <div class="dropdown-header notifications">
                    <strong>{{ trans('Sidebar_trans.Notifications') }}</strong>
                    <span class="badge badge-pill badge-warning">{{ $unreadCount }}</span>
                </div>
                <div class="dropdown-divider"></div>
                @if($unreadNotifications->count() > 0)
                    @foreach($unreadNotifications as $notification)
                        @php $data = $notification->data; @endphp
                        <a href="{{ $data['url'] ?? '#' }}" class="dropdown-item notification-item" data-id="{{ $notification->id }}">
                            <i class="{{ $data['icon'] ?? 'fas fa-bell' }} text-{{ $data['color'] ?? 'info' }}"></i>
                            {{ $data['message'] ?? 'إشعار جديد' }}
                            <small class="float-right text-muted time">{{ $notification->created_at->diffForHumans() }}</small>
                        </a>
                    @endforeach
                    <div class="dropdown-divider"></div>
                    @php
                        // Determine the notifications route based on the active guard
                        $notifRoute = 'notifications.index'; // default (admin)
                        if (auth('student')->check()) {
                            $notifRoute = 'student.notifications.index';
                        } elseif (auth('teacher')->check()) {
                            $notifRoute = 'teacher.notifications.index';
                        } elseif (auth('parent')->check()) {
                            $notifRoute = 'parent.notifications.index';
                        }
                    @endphp
                    <a href="{{ route($notifRoute) }}" class="dropdown-item text-center text-primary">
                        <small>{{ trans('Sidebar_trans.View_all') ?? 'عرض الكل' }}</small>
                    </a>
                @else
                    <a href="#" class="dropdown-item text-center text-muted">
                        <small>لا توجد إشعارات جديدة</small>
                    </a>
                @endif
            </div>
        </li>
        <li class="nav-item dropdown ">
            <a class="nav-link top-nav" data-toggle="dropdown" href="#" role="button" aria-haspopup="true"
                aria-expanded="true"> <i class=" ti-view-grid"></i> </a>
            <div class="dropdown-menu dropdown-menu-right dropdown-big">
                <div class="dropdown-header">
                    <strong>{{ trans('Sidebar_trans.quick_links') ?? 'روابط سريعة' }}</strong>
                </div>
                <div class="dropdown-divider"></div>
                <div class="nav-grid">
                    @foreach($quickLinks as $i => $ql)
                        @php if ($i > 0 && $i % 2 === 0) { echo '</div><div class="nav-grid">'; } @endphp
                        <a href="{{ route($ql['route']) }}" class="nav-grid-item">
                            <i class="{{ $ql['icon'] }} text-{{ $ql['color'] }}"></i>
                            <h5>{{ $ql['label'] }}</h5>
                        </a>
                    @endforeach
                </div>
            </div>
        </li>
        <li class="nav-item dropdown mr-30">
            <a class="nav-link nav-pill user-avatar" data-toggle="dropdown" href="#" role="button"
                aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-user-circle" style="font-size: 28px; color: #6c758d;"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <div class="dropdown-header">
                    <div class="media">
                        <div class="media-body">
                            <h5 class="mt-0 mb-0">{{ Auth::user()->name }}</h5>
                            <span>{{ Auth::user()->email }}</span>
                        </div>
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route($notifRoute) }}"><i class="text-secondary ti-bell"></i>الإشعارات</a>
                <a class="dropdown-item" href="{{ route($announcementsRoute) }}"><i class="text-success ti-announcement"></i>الإعلانات</a>
                <a class="dropdown-item" href="{{ route($profileRoute) }}"><i class="text-warning ti-user"></i>الملف الشخصي</a>
                <div class="dropdown-divider"></div>
                @if($activeGuard === 'web')
                    <a class="dropdown-item" href="{{ route('notifications.preferences') }}"><i class="text-info ti-settings"></i>الإعدادات</a>
                @else
                    <a class="dropdown-item" href="{{ route($dashboardRoute) }}"><i class="text-info ti-home"></i>لوحتي</a>
                @endif
                @if (auth('student')->check())
                    <form method="GET" action="{{ route('logout', 'student') }}">
                    @elseif(auth('teacher')->check())
                        <form method="GET" action="{{ route('logout', 'teacher') }}">
                        @elseif(auth('parent')->check())
                            <form method="GET" action="{{ route('logout', 'parent') }}">
                            @else
                                <form method="GET" action="{{ route('logout', 'web') }}">
                @endif

                @csrf
                <a class="dropdown-item" href="#"
                    onclick="event.preventDefault();this.closest('form').submit();"><i class="bx bx-log-out"></i>تسجيل
                    الخروج</a>
                </form>
            </div>
        </li>
    </ul>
</nav>

<script>
// زر ملء الشاشة (fullscreen) — كان معطّلاً بلا معالج.
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btnFullscreen');
    if (!btn) return;
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (!document.fullscreenElement && !document.webkitFullscreenElement) {
            var el = document.documentElement;
            (el.requestFullscreen || el.webkitRequestFullscreen || function(){}).call(el);
        } else {
            (document.exitFullscreen || document.webkitExitFullscreen || function(){}).call(document);
        }
    });
});
</script>

<!--=================================
header End-->
