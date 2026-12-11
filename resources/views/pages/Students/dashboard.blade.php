<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'ar' ? 'ar' : 'en' }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
@section('title')
{{trans('main_trans.Main_title')}}
@stop
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="keywords" content="HTML5 Template" />
    <meta name="description" content="Webmin - Bootstrap 4 & Angular 5 Admin Dashboard Template" />
    <meta name="author" content="potenzaglobalsolutions.com" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600&display=swap" rel="stylesheet">
    @include('layouts.head')
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
</head>

<body class="student-page" style="font-family: 'Cairo', sans-serif">

    <div class="wrapper student-scope" style="font-family: 'Cairo', sans-serif">

        <div id="pre-loader">
            <img src="{{ URL::asset('assets/images/pre-loader/loader-01.svg') }}" alt="">
        </div>

        @include('layouts.main-header')
        @include('layouts.main-sidebar')

        {{-- ===== Main content ===== --}}
        <div class="content-wrapper">
            @php
                $stu = auth()->user();
                $gradeId = $stu->Grade_id;
                $classroomId = $stu->Classroom_id;
                $sectionId = $stu->section_id;
                $today = \Carbon\Carbon::today();

                // ---- الحصة القادمة (online_class للصف القادمة زمنياً) ----
                $nextClass = \App\Models\online_class::where('Grade_id', $gradeId)
                    ->where('Classroom_id', $classroomId)
                    ->where('start_at', '>=', now())
                    ->orderBy('start_at', 'asc')->first();

                // ---- تسليمات الطالب (لتمييز حالة كل واجب: جديد/مكتمل/بانتظار مراجعة) ----
                $mySubmissions = \App\Models\HomeworkSubmission::where('student_id', $stu->id)
                    ->get()->keyBy('homework_id');
                $myHomeworkIds = $mySubmissions->keys()->all();

                // ---- Stats (one query each, cached) ----
                // الواجبات المعلّقة فعلاً = واجبات صفّه التي لم يُسلّمها بعد (وليس كل الواجبات)
                $pendingHomework = \App\Models\Homework::where('grade_id', $gradeId)
                    ->where('classroom_id', $classroomId)->where('section_id', $sectionId)
                    ->whereNotIn('id', $myHomeworkIds)->count();
                $availableExams = \App\Models\Quizze::whereHas('subject', fn($q) =>
                        $q->where('grade_id', $gradeId)->where('classroom_id', $classroomId))
                    ->whereDoesntHave('degree', fn($q) => $q->where('student_id', $stu->id))->count();
                $avgDegree = \App\Models\Degree::where('student_id', $stu->id)->avg('score');
                $takenExams = \App\Models\Degree::where('student_id', $stu->id)->distinct('quizze_id')->count('quizze_id');

                // ---- Today's tasks: homework (with due_date) + available exams, merged + sorted by urgency ----
                $hwTasks = \App\Models\Homework::where('grade_id', $gradeId)
                    ->where('classroom_id', $classroomId)->where('section_id', $sectionId)
                    ->with('subject')->orderBy('due_date', 'asc')->limit(8)->get()
                    ->map(function($h) use ($mySubmissions) {
                        $sub = $mySubmissions->get($h->id);
                        $status = $sub ? $sub->status : 'new';
                        return (object)[
                            'kind' => 'hw',
                            'title' => $h->getTranslation('title','ar'),
                            'subject' => $h->subject ? $h->subject->getTranslation('name','ar') : '',
                            'due' => $h->due_date,
                            'url' => '/en/my_homework/' . $h->id,
                            'icon' => 'fa-tasks',
                            'status' => $status,
                            'btnLabel' => $sub ? 'أكمل / راجع' : 'ابدأ',
                        ];
                    });
                $takenIds = \App\Models\Degree::where('student_id', $stu->id)->pluck('quizze_id')->unique();
                $examTasks = \App\Models\Quizze::whereHas('subject', fn($q) =>
                        $q->where('grade_id', $gradeId)->where('classroom_id', $classroomId))
                    ->whereNotIn('id', $takenIds)
                    ->with('subject')->orderBy('available_to', 'asc')->limit(8)->get()
                    ->map(function($q) use ($stu) {
                        return (object)[
                            'kind' => 'exam',
                            'title' => $q->getTranslation('name','ar'),
                            'subject' => $q->subject ? $q->subject->getTranslation('name','ar') : '',
                            'due' => $q->available_to,
                            'url' => '/en/student_exams',
                            'icon' => 'fa-pen-alt',
                            'duration' => $q->duration_minutes,
                        ];
                    });
                $tasks = $hwTasks->concat($examTasks)->sortBy(function($t){
                    return $t->due ? strtotime($t->due) : 9999999999;
                })->take(6);

                // ---- Subject progress (avg degree per subject) ----
                $subjectProgress = \App\Models\Degree::where('student_id', $stu->id)
                    ->whereNotNull('quizze_id')->with('quizze.subject')
                    ->get()->groupBy(fn($d) => $d->quizze && $d->quizze->subject ? $d->quizze->subject->id : 0)
                    ->map(function($grp){
                        $subj = $grp->first()->quizze->subject ?? null;
                        return (object)[
                            'name' => $subj ? $subj->getTranslation('name','ar') : 'مادة',
                            'avg' => round($grp->avg('score'), 1),
                        ];
                    })->sortByDesc('avg')->take(5)->values();

                // ---- Latest grades ----
                $latestGrades = \App\Models\Degree::where('student_id', $stu->id)
                    ->whereNotNull('quizze_id')->with('quizze')
                    ->orderByDesc('id')->limit(5)->get();

                // ---- Announcements for students ----
                $announcements = \App\Models\Announcement::where('is_published', 1)
                    ->where(function($q){
                        $q->where('target_audience','students')->orWhere('target_audience','all');
                    })
                    ->where('publish_at','<=', now())->orderByDesc('publish_at')->limit(4)->get();

                // ---- المواد الدراسية للطالب (عدد + قائمة مختصرة بروابط مباشرة) ----
                $subjectsList = \App\Models\Subject::where('grade_id', $gradeId)
                    ->where('classroom_id', $classroomId)->where('is_active', 1)
                    ->orderBy('id')->limit(8)->get();
                $subjectsCount = $subjectsList->count();

                // ---- الدرجات الجديدة (آخر 7 أيام) ----
                $newGradesCount = \App\Models\Degree::where('student_id', $stu->id)
                    ->where('created_at','>=', now()->subDays(7))
                    ->distinct('quizze_id')->count('quizze_id');

                // ---- إشعارات غير مقروءة ----
                $unreadNotifications = \DB::table('notifications')
                    ->where('notifiable_type','App\\Models\\Student')
                    ->where('notifiable_id', $stu->id)->whereNull('read_at')->count();

                // ---- جدول اليوم: الحصص مرتبة بالوقت مع المادة والمعلم ----
                $dayMap = [1=>'الاثنين',2=>'الثلاثاء',3=>'الأربعاء',4=>'الخميس',5=>'الجمعة',6=>'السبت',7=>'الأحد'];
                $todayAr = $dayMap[now()->dayOfWeekIso] ?? null;
                $todayTimetable = \App\Models\Timetable::where('Grade_id', $gradeId)
                    ->where('Classroom_id', $classroomId)
                    ->when($sectionId, fn($q)=>$q->where('section_id', $sectionId))
                    ->where('day', $todayAr)
                    ->with(['period','subject','teacher'])
                    ->get()
                    ->sortBy(fn($t)=> optional($t->period)->number ?? 0)
                    ->values();

                // ---- جدول الحصص الأسبوعي (كل أيام الأسبوع) ----
                $weekOrder = ['السبت','الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس'];
                $weeklyTimetable = \App\Models\Timetable::where('Grade_id', $gradeId)
                    ->where('Classroom_id', $classroomId)
                    ->when($sectionId, fn($q)=>$q->where('section_id', $sectionId))
                    ->with(['period','subject','teacher'])
                    ->get();
                $weekDays = array_values(array_filter($weekOrder, fn($d)=> $weeklyTimetable->contains('day', $d)));
                if (empty($weekDays)) { $weekDays = $weekOrder; }
                $periods = $weeklyTimetable->map(fn($t)=> $t->period)->filter()->unique('id')->sortBy('number')->values();
                $weekGrid = []; // [period_id][day] => entry
                foreach ($weeklyTimetable as $t) {
                    $pid = $t->period_id ?? 0;
                    $weekGrid[$pid][$t->day] = $t;
                }

                // ---- بطاقات المواد: معلم + واجبات معلّقة لكل مادة + معدّل الطالب فيها ----
                $hwPerSubject = \App\Models\Homework::where('grade_id', $gradeId)
                    ->where('classroom_id', $classroomId)->where('section_id', $sectionId)
                    ->whereNotIn('id', $myHomeworkIds)
                    ->select('subject_id', \DB::raw('count(*) as cnt'))
                    ->groupBy('subject_id')->pluck('cnt','subject_id');
                $subjectsCards = \App\Models\Subject::where('grade_id', $gradeId)
                    ->where('classroom_id', $classroomId)->where('is_active', 1)
                    ->with('teacher')->orderBy('id')->limit(9)->get();
                $subjAvg = \App\Models\Degree::where('student_id', $stu->id)->whereNotNull('quizze_id')
                    ->with('quizze.subject')->get()
                    ->groupBy(fn($d)=> $d->quizze && $d->quizze->subject ? $d->quizze->subject->id : 0)
                    ->map(fn($g)=> round($g->avg('score'), 1));
                $subjectIconMap = [
                    'رياض'=>'fa-calculator','عرب'=>'fa-pen-fancy','لغة'=>'fa-pen-fancy','إنجليز'=>'fa-language','english'=>'fa-language',
                    'علوم'=>'fa-flask','فيزياء'=>'fa-atom','كيمياء'=>'fa-vial','أحياء'=>'fa-dna','حيوان'=>'fa-dna','نبات'=>'fa-leaf',
                    'تاريخ'=>'fa-landmark','جغراف'=>'fa-globe-americas','اجتماع'=>'fa-globe-africa','حاسوب'=>'fa-laptop-code','حاسب'=>'fa-laptop-code','برمج'=>'fa-code','رقمنة'=>'fa-code',
                    'قرآن'=>'fa-book-quran','قران'=>'fa-book-quran','دين'=>'fa-book','إسلام'=>'fa-mosque','فقه'=>'fa-scale-balanced','تجويد'=>'fa-book-quran',
                    'فن'=>'fa-palette','رسم'=>'fa-palette','موسيق'=>'fa-music','رياضة'=>'fa-futbol','بدن'=>'fa-futbol','إنجليز'=>'fa-language',
                ];
                $subjIconFor = function($name) use ($subjectIconMap) {
                    foreach ($subjectIconMap as $k=>$ic) { if (mb_stripos($name, $k) !== false) { return $ic; } }
                    return 'fa-book';
                };
                $subjectColors = ['primary','success','info','warning','danger'];
            @endphp

            {{-- ===== Hero welcome ===== --}}
            <div class="stu-hero">
                <h3>مرحباً بك، {{ $stu->name }} 👋</h3>
                <p>إليك ملخّص نشاطك الدراسي اليوم — {{ now()->format('Y/m/d') }}</p>
                <i class="fas fa-graduation-cap stu-hero-icon"></i>
            </div>

            {{-- ===== الحصة القادمة ===== --}}
            @if($nextClass)
                <div class="stu-next-class mb-3">
                    <span class="stu-nc-ic"><i class="fas fa-chalkboard-teacher"></i></span>
                    <div style="flex:1; min-width:180px">
                        <div class="stu-nc-title">{{ $nextClass->topic }}</div>
                        <div class="stu-nc-meta">
                            <i class="fas fa-user-tie"></i> {{ $nextClass->created_by }}
                            · <i class="fas fa-clock"></i> {{ \Carbon\Carbon::parse($nextClass->start_at)->format('Y/m/d - h:i A') }}
                            · {{ $nextClass->duration }} دقيقة
                        </div>
                    </div>
                    @if($nextClass->join_url)
                        <a href="{{ $nextClass->join_url }}" target="_blank" rel="noopener" class="stu-btn stu-btn-primary" style="background:#fff;color:#3b5bdb">
                            <i class="fas fa-video"></i> انضمام
                        </a>
                    @endif
                </div>
            @endif

            {{-- ===== ما يحتاج انتباهك اليوم: إشعارات جديدة ===== --}}
            @if($unreadNotifications > 0)
                <a href="{{ route('student.notifications.index') }}" class="stu-attention-banner">
                    <span class="stu-att-ic"><i class="fas fa-bell"></i></span>
                    <span class="stu-att-text">
                        لديك <strong>{{ $unreadNotifications }}</strong> إشعار جديد لم تطّلع عليه — اضغط للمراجعة.
                    </span>
                    <span class="stu-att-go"><i class="fas fa-arrow-left"></i></span>
                </a>
            @endif

            {{-- ===== جدول اليوم: الحصص مرتبة بالوقت مع المادة والمعلم ===== --}}
            <div class="stu-card stu-timetable-card">
                <h5 class="stu-section-title">
                    <i class="fas fa-calendar-day"></i> جدول اليوم — {{ $todayAr ?? '—' }}
                </h5>
                @if($todayTimetable->isEmpty())
                    <div class="stu-empty">
                        <i class="fas fa-mug-hot" style="font-size:2rem;color:#6c757d"></i>
                        <p style="margin:6px 0 0">لا توجد حصص مُجدولة لهذا اليوم. استغلّ الوقت لمراجعة دروسك أو إنجاز واجباتك.</p>
                    </div>
                @else
                    <ul class="stu-timetable">
                        @foreach($todayTimetable as $tt)
                            @php
                                $subjName = $tt->subject ? $tt->subject->getTranslation('name','ar') : 'مادة';
                                $teacherName = $tt->teacher ? $tt->teacher->getTranslation('name','ar') : '—';
                                $pName = $tt->period ? $tt->period->name_ar : ('الحصة ' . ($tt->period_id ?? ''));
                                $pTime = $tt->period && $tt->period->start_time
                                    ? \Carbon\Carbon::parse($tt->period->start_time)->format('h:i A') . ' - ' . \Carbon\Carbon::parse($tt->period->end_time)->format('h:i A')
                                    : '';
                            @endphp
                            <li class="stu-tt-row">
                                <span class="stu-tt-time">{{ $pTime }}</span>
                                <div class="stu-tt-main">
                                    <div class="stu-tt-period">{{ $pName }}</div>
                                    <div class="stu-tt-subject">{{ $subjName }}</div>
                                    <div class="stu-tt-meta">
                                        <i class="fas fa-user-tie"></i> {{ $teacherName }}
                                        @if($tt->room) · <i class="fas fa-door-open"></i> {{ $tt->room }} @endif
                                        @if($tt->double_length) · <span class="stu-badge info">حصة مزدوجة</span> @endif
                                    </div>
                                </div>
                                @if($tt->subject_id)
                                    <a href="{{ route('student.subjects.show', $tt->subject_id) }}" class="stu-btn stu-btn-primary stu-tt-go">
                                        <i class="fas fa-book-open"></i> الدرس
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- ===== Quick actions (one tap to main sections) ===== --}}
            <div class="stu-quickactions">
                <a href="{{ route('student.subjects.index') }}" class="stu-qa stu-qa-primary">
                    <span class="stu-qa-ic"><i class="fas fa-book"></i></span>
                    <span class="stu-qa-label">موادي</span>
                    <span class="stu-qa-sub">استعرض المواد والدروس</span>
                </a>
                <a href="{{ route('student.homework.index') }}" class="stu-qa stu-qa-warning">
                    <span class="stu-qa-ic"><i class="fas fa-tasks"></i></span>
                    <span class="stu-qa-label">واجباتي</span>
                    <span class="stu-qa-sub">{{ $pendingHomework }} واجب معلق</span>
                </a>
                <a href="{{ route('student_exams.index') }}" class="stu-qa stu-qa-info">
                    <span class="stu-qa-ic"><i class="fas fa-pen-alt"></i></span>
                    <span class="stu-qa-label">اختباراتي</span>
                    <span class="stu-qa-sub">{{ $availableExams }} متاح الآن</span>
                </a>
                <a href="{{ route('student.notifications.index') }}" class="stu-qa stu-qa-success">
                    <span class="stu-qa-ic"><i class="fas fa-bell"></i></span>
                    <span class="stu-qa-label">إشعاراتي</span>
                    <span class="stu-qa-sub">آخر التحديثات</span>
                </a>
            </div>

            {{-- ===== Stat cards (أيقونات كبيرة ملوّنة مثل لوحة الإدارة، ومرتبطة بالطالب) ===== --}}
            <div class="stu-stats">
                <a href="{{ route('student.homework.index') }}" class="stu-stat-card stu-stat-link">
                    <div class="stu-stat-icon stu-ic-warning"><i class="fas fa-tasks"></i></div>
                    <div><div class="stu-stat-value">{{ $pendingHomework }}</div><div class="stu-stat-label">واجبات معلّقة</div></div>
                </a>
                <a href="{{ route('student.timetable') }}" class="stu-stat-card stu-stat-link">
                    <div class="stu-stat-icon stu-ic-primary"><i class="fas fa-table"></i></div>
                    <div><div class="stu-stat-value">{{ $todayTimetable->count() }}</div><div class="stu-stat-label">حصص اليوم</div></div>
                </a>
                <a href="{{ route('student_exams.index') }}" class="stu-stat-card stu-stat-link">
                    <div class="stu-stat-icon stu-ic-info"><i class="fas fa-book"></i></div>
                    <div><div class="stu-stat-value">{{ $availableExams }}</div><div class="stu-stat-label">اختبارات متاحة</div></div>
                </a>
                <a href="{{ route('student_exams.index') }}" class="stu-stat-card stu-stat-link">
                    <div class="stu-stat-icon stu-ic-success"><i class="fas fa-award"></i></div>
                    <div><div class="stu-stat-value">{{ $newGradesCount }}</div><div class="stu-stat-label">درجات جديدة (٧ أيام)</div></div>
                </a>
                <a href="{{ route('student.subjects.index') }}" class="stu-stat-card stu-stat-link">
                    <div class="stu-stat-icon stu-ic-danger"><i class="fas fa-book-reader"></i></div>
                    <div><div class="stu-stat-value">{{ $subjectsCount }}</div><div class="stu-stat-label">مواد دراسية</div></div>
                </a>
                <div class="stu-stat-card">
                    <div class="stu-stat-icon stu-ic-star"><i class="fas fa-star"></i></div>
                    <div><div class="stu-stat-value">{{ is_numeric($avgDegree) ? number_format($avgDegree, 1) : '0' }}</div><div class="stu-stat-label">معدّل درجاتي</div></div>
                </div>
            </div>

            {{-- ===== موادي الدراسية: بطاقات ملونة جذابة بالمعلم والإحصائيات ===== --}}
            <div class="stu-card">
                <h5 class="stu-section-title"><i class="fas fa-book-open"></i> موادي الدراسية</h5>
                @if($subjectsCards->isEmpty())
                    <div class="stu-empty">
                        <i class="fas fa-books"></i>
                        <p>لا توجد مواد مسجّلة لصفّك حالياً.</p>
                    </div>
                @else
                    <div class="stu-subject-grid">
                        @foreach($subjectsCards as $i => $subj)
                            @php
                                $color = $subjectColors[$i % count($subjectColors)];
                                $sName = $subj->getTranslation('name','ar');
                                $sIcon = $subjIconFor($sName);
                                $teacherName = $subj->teacher ? $subj->teacher->getTranslation('name','ar') : '—';
                                $pending = (int) $hwPerSubject->get($subj->id, 0);
                                $avg = $subjAvg->get($subj->id);
                            @endphp
                            <a href="{{ route('student.subjects.show', $subj->id) }}" class="stu-subject-card">
                                <div class="stu-subj-head {{ $color }}">
                                    <span class="stu-subj-icon"><i class="fas {{ $sIcon }}"></i></span>
                                    <h5>{{ $sName }}</h5>
                                </div>
                                <div class="stu-subj-body">
                                    <div class="stu-subj-teacher"><i class="fas fa-user-tie"></i> {{ $teacherName }}</div>
                                    <div class="stu-subj-stats">
                                        <div class="stu-subj-stat">
                                            <div class="num warning">{{ $pending }}</div><span class="lbl">واجبات</span>
                                        </div>
                                        <div class="stu-subj-stat">
                                            <div class="num info">{{ is_numeric($avg) ? number_format($avg, 0) : '—' }}</div><span class="lbl">معدّلي</span>
                                        </div>
                                        <div class="stu-subj-stat">
                                            <div class="num success"><i class="fas fa-arrow-left"></i></div><span class="lbl">الدروس</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="stu-subj-foot">ادخل المادة</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ===== ما يحتاج انتباهك اليوم: واجبات/اختبارات + أزرار إجراء واضحة ===== --}}
            <div class="stu-card">
                <h5 class="stu-section-title"><i class="fas fa-list-check"></i> ما يحتاج انتباهك اليوم — ابدأ من هنا</h5>
                @if($tasks->isEmpty())
                    <div class="stu-empty">
                        <i class="fas fa-circle-check" style="font-size:2rem;color:#28a745"></i>
                        <h5>لا توجد مهام معلّقة اليوم — أحسنت!</h5>
                        <p>استغلّ وقتك لمراجعة دروسك أو الاطلاع على جدولك.</p>
                        <div style="margin-top:10px; display:flex; gap:8px; justify-content:center; flex-wrap:wrap">
                            <a href="{{ route('student.subjects.index') }}" class="stu-btn stu-btn-primary">تصفّح موادي</a>
                            <a href="{{ route('student.help') }}" class="stu-btn stu-btn-link">دليل الاستخدام</a>
                        </div>
                    </div>
                @else
                    <ul class="stu-tasks">
                        @foreach($tasks as $t)
                            @php
                                $dueClass = 'stu-due-ok'; $dueText = 'بدون موعد';
                                if ($t->due) {
                                    $days = \Carbon\Carbon::parse($t->due)->startOfDay()->diffInDays($today, false);
                                    if ($days < 0) { $dueText = 'متبقّي '.abs($days).' يوم'; $dueClass = $days >= -2 ? 'stu-due-urgent' : 'stu-due-soon'; }
                                    elseif ($days === 0) { $dueText = 'اليوم'; $dueClass = 'stu-due-urgent'; }
                                    else { $dueText = 'منتهي قبل '.$days.' يوم'; $dueClass = 'stu-due-urgent'; }
                                }
                            @endphp
                            <li class="stu-task stu-task-{{ $t->kind }}">
                                <span class="stu-task-ic"><i class="fas {{ $t->icon }}"></i></span>
                                <div class="stu-task-main">
                                    <div class="stu-task-title">{{ $t->title }}</div>
                                    <div class="stu-task-meta">
                                        {{ $t->subject ?: 'عام' }}
                                        @if($t->kind === 'exam' && !empty($t->duration)) · {{ $t->duration }} دقيقة @endif
                                        @if($t->kind === 'hw')
                                            @if($t->status === 'graded') · <span class="stu-badge success">تم التقييم</span>
                                            @elseif($t->status === 'needs_review') · <span class="stu-badge warning">بانتظار المراجعة</span>
                                            @elseif($t->status === 'submitted') · <span class="stu-badge info">تم التسليم</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                <span class="stu-due {{ $dueClass }}">{{ $dueText }}</span>
                                <a href="{{ url($t->url) }}" class="stu-task-go stu-btn-primary">
                                    {{ $t->btnLabel ?? ($t->kind === 'exam' ? 'ابدأ' : 'فتح') }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- ===== Two-column: results + progress/announcements ===== --}}
            <div class="stu-two-col">
                <div class="stu-col-stack">
                    {{-- Results chart --}}
                    <div class="stu-card">
                        <h5 class="stu-section-title"><i class="fas fa-chart-bar"></i> نتائج اختباراتي الأخيرة</h5>
                        <canvas id="studentResultsChart" height="90"></canvas>
                    </div>
                    {{-- Latest grades list --}}
                    <div class="stu-card">
                        <h5 class="stu-section-title"><i class="fas fa-award"></i> آخر الدرجات</h5>
                        @if($latestGrades->isEmpty())
                            <div class="stu-empty">لم تخض أي اختبار بعد.</div>
                        @else
                            @foreach($latestGrades as $g)
                                @php
                                    $sc = $g->score;
                                    $pill = $sc >= 90 ? 'stu-grade-good' : ($sc >= 70 ? 'stu-grade-mid' : 'stu-grade-low');
                                @endphp
                                <div class="stu-grade-row">
                                    <div class="stu-grade-name">{{ $g->quizze ? $g->quizze->getTranslation('name','ar') : 'اختبار' }}</div>
                                    <span class="stu-grade-pill {{ $pill }}">{{ $sc >= 90 ? 'ممتاز' : ($sc >= 70 ? 'جيد' : 'يحتاج مراجعة') }}</span>
                                    <div class="stu-grade-score">{{ number_format($sc,1) }}</div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <div class="stu-col-stack">
                    {{-- Subject progress --}}
                    <div class="stu-card">
                        <h5 class="stu-section-title"><i class="fas fa-trophy"></i> تقدّمي في المواد</h5>
                        @if($subjectProgress->isEmpty())
                            <div class="stu-empty">ستظهر أشرطة التقدّم بعد أداء أول اختبار.</div>
                        @else
                            @foreach($subjectProgress as $sp)
                                <div class="stu-prog-item">
                                    <div class="stu-prog-head">
                                        <span class="stu-prog-name">{{ $sp->name }}</span>
                                        <span>{{ number_format($sp->avg,1) }}%</span>
                                    </div>
                                    <div class="stu-prog-bar"><div class="stu-prog-fill" style="width: {{ min(100, max(0, (int)$sp->avg)) }}%"></div></div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    {{-- Announcements --}}
                    <div class="stu-card">
                        <h5 class="stu-section-title"><i class="fas fa-bullhorn"></i> إعلانات المدرسة</h5>
                        @if($announcements->isEmpty())
                            <div class="stu-empty">لا توجد إعلانات حالياً.</div>
                        @else
                            @foreach($announcements as $an)
                                <div class="stu-announce">
                                    <div class="stu-an-title">{{ $an->title }}</div>
                                    <div class="stu-an-body">{{ \Illuminate\Support\Str::limit(strip_tags($an->body), 110) }}</div>
                                    <div class="stu-an-date">{{ $an->publish_at ? $an->publish_at->format('Y/m/d') : '' }}</div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== جدول الحصص الأسبوعي ===== --}}
            <div class="stu-card stu-week-card">
                <h5 class="stu-section-title">
                    <i class="fas fa-table"></i> جدول الحصص الأسبوعي
                    @if($todayAr)<span class="stu-week-hint">عمود اليوم مظلَّل</span>@endif
                </h5>
                @if($weeklyTimetable->isEmpty())
                    <div class="stu-empty">
                        <i class="fas fa-calendar-xmark"></i>
                        <p>لم يُجدول جدول الحصص بعد. راجع إدارة المدرسة.</p>
                    </div>
                @else
                    <div class="stu-week-scroll">
                        <table class="stu-week-table">
                            <thead>
                                <tr>
                                    <th class="stu-week-corner">الحصة \ اليوم</th>
                                    @foreach($weekDays as $d)
                                        <th class="@if($d === $todayAr) stu-week-today-col @endif">{{ $d }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($periods as $p)
                                    @php $isBreak = (bool) $p->is_break; @endphp
                                    <tr>
                                        <td class="stu-week-period">
                                            <div class="stu-week-pname">{{ $p->name_ar ?: 'الحصة ' . $p->number }}</div>
                                            <div class="stu-week-ptime">
                                                @if($p->start_time){{ \Carbon\Carbon::parse($p->start_time)->format('h:i') }}@endif
                                                @if($p->end_time)–{{ \Carbon\Carbon::parse($p->end_time)->format('h:i') }}@endif
                                            </div>
                                        </td>
                                        @foreach($weekDays as $d)
                                            @php $cell = $weekGrid[$p->id][$d] ?? null; @endphp
                                            <td class="@if($d === $todayAr) stu-week-today-col @endif @if($isBreak) stu-week-break @endif">
                                                @if($isBreak)
                                                    <span class="stu-week-breaklabel">استراحة</span>
                                                @elseif($cell && $cell->subject)
                                                    <div class="stu-week-subj">{{ $cell->subject->getTranslation('name','ar') }}</div>
                                                    <div class="stu-week-teacher">{{ $cell->teacher ? $cell->teacher->getTranslation('name','ar') : '' }}</div>
                                                    @if($cell->room)<div class="stu-week-room"><i class="fas fa-door-open"></i> {{ $cell->room }}</div>@endif
                                                @else
                                                    <span class="stu-week-empty">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- ===== Calendar ===== --}}
            <div class="calendar-main mb-30">
                <livewire:calender-student />
            </div>

            @include('layouts.footer')
        </div>
    </div>
    </div>
    </div>

    @include('layouts.footer-scripts')
    @livewireScripts
    @stack('scripts')

    {{-- ===== Chart.js ===== --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    (function() {
        Chart.defaults.font.family = "'Cairo', 'Tajawal', sans-serif";
        Chart.defaults.font.size = 12;
        @php
            $sDegrees = \App\Models\Degree::where('student_id', auth()->user()->id)
                ->with('quizze')->orderBy('id', 'desc')->take(8)->get();
        @endphp
        var sCtx = document.getElementById('studentResultsChart');
        if (sCtx) {
            new Chart(sCtx, {
                type: 'bar',
                data: {
                    labels: @json($sDegrees->map(function($d){ return $d->quizze ? $d->quizze->getTranslation('name','ar') : 'اختبار'; })),
                    datasets: [{
                        label: 'الدرجة',
                        data: @json($sDegrees->pluck('score')),
                        backgroundColor: 'rgba(54, 162, 235, 0.7)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
            });
        }
    })();
    </script>
</body>

</html>
