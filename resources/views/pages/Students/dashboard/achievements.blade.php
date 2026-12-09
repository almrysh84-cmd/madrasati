@extends('layouts.master')

@section('css')
    @toastr_css
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
    @section('title')
        إنجازاتي
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        إنجازاتي
    @stop
@endsection

@section('content')
<div class="student-scope" style="font-family:'Cairo',sans-serif">
    <div class="stu-card">
        <h4 class="stu-section-title"><i class="fas fa-trophy"></i> إنجازاتي</h4>
        <p class="text-muted" style="font-size:smaller">
            <i class="fas fa-info-circle"></i> تُفتح الشارات بإنجازك الفعلي (تسليم واجب، أداء اختبار، درجة ممتازة).
            لا توجد لوحات ترتيب علنية، ولا معاقبة على الانقطاع — هذه مساحة تحفيز شخصية فقط.
        </p>

        {{-- الهدف الأسبوعي --}}
        <div class="stu-week-goal">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong><i class="fas fa-bullseye"></i> هدف هذا الأسبوع</strong>
                <span class="text-muted">{{ $weekTotal }}/{{ $weekGoal }} نشاط</span>
            </div>
            <div class="stu-prog-bar"><div class="stu-prog-fill" style="width:{{ $weekPct }}%"></div></div>
            <small class="text-muted">سلّم {{ $weekTotal >= $weekGoal ? 'وحقّق الهدف 🎉' : 'واجباً أو راجع درساً للوصول إلى '.$weekGoal.' أنشطة هذا الأسبوع.' }}</small>
        </div>

        {{-- الشارات --}}
        <h5 class="stu-section-title mt-4"><i class="fas fa-medal"></i> الشارات ({{ $unlockedCount }}/{{ count($badges) }})</h5>
        <div class="stu-badges-grid">
            @foreach($badges as $b)
                <div class="stu-badge-card {{ $b->unlocked ? 'unlocked' : 'locked' }}">
                    <div class="stu-badge-ic"><i class="fas {{ $b->icon }}"></i></div>
                    <div class="stu-badge-name">{{ $b->name }}</div>
                    <div class="stu-badge-desc">{{ $b->desc }}</div>
                    @if(!$b->unlocked)
                        <div class="stu-prog-bar mini"><div class="stu-prog-fill" style="width:{{ $b->progress }}%"></div></div>
                        <small class="text-muted">{{ $b->progress }}%</small>
                    @else
                        <span class="stu-badge unlocked-pill"><i class="fas fa-check"></i> مفتوحة</span>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- إحصاءات سريعة --}}
        <div class="stu-stats mt-3">
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-warning"><i class="fas fa-tasks"></i></div>
                <div><div class="stu-stat-value">{{ $hwDone }}</div><div class="stu-stat-label">واجبات سلّمتها</div></div>
            </div>
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-info"><i class="fas fa-pen-alt"></i></div>
                <div><div class="stu-stat-value">{{ $examsTaken }}</div><div class="stu-stat-label">اختبارات أديتها</div></div>
            </div>
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-success"><i class="fas fa-star"></i></div>
                <div><div class="stu-stat-value">{{ $perfectScores }}</div><div class="stu-stat-label">درجات ممتازة (90+)</div></div>
            </div>
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-primary"><i class="fas fa-percentage"></i></div>
                <div><div class="stu-stat-value">{{ number_format($avg,1) }}</div><div class="stu-stat-label">معدّلك</div></div>
            </div>
        </div>

        {{-- اقتراح مراجعة --}}
        @if($weakSubject)
            <div class="stu-review-suggest">
                <h6 class="mb-1"><i class="fas fa-lightbulb"></i> اقتراح مراجعة</h6>
                <p class="mb-2">معدّلك في <strong>{{ $weakSubject->name }}</strong> {{ number_format($weakSubject->avg,1) }} — يمكنك تحسينه بمراجعة دروس المادة وإعادة التمارين.</p>
                <a href="{{ url('/en/student_subjects/'.$weakSubject->id) }}" class="stu-btn stu-btn-primary">
                    <i class="fas fa-book-reader"></i> ابدأ مراجعة {{ $weakSubject->name }}
                </a>
            </div>
        @else
            <div class="stu-review-suggest">
                <h6 class="mb-1"><i class="fas fa-thumbs-up"></i> أحسنت!</h6>
                <p class="mb-0">معدّلاتك في جميع المواد جيدة (70+). استمر على هذا الأداء وجرّب تحدياً جديداً.</p>
            </div>
        @endif
    </div>
</div>
@endsection

@section('js')
    @toastr_js
    @toastr_render
@endsection
