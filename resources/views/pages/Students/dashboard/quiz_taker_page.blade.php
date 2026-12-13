@extends('layouts.master')

@section('css')
    @toastr_css
    @section('title')
        اختبار: {{ $quiz->getTranslation('name', 'ar') }}
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        أداء الاختبار
    @stop
@endsection

@section('content')
    <style>
        /* ======== بطاقات الاختبار الأنيقة ======== */
        .quiz-hero {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 55%, #ec4899 100%);
            border-radius: 18px 18px 0 0;
            color: #fff;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .quiz-hero .quiz-name { font-size: 1.25rem; font-weight: 700; text-shadow: 0 1px 4px rgba(0,0,0,.18); }
        .quiz-hero .quiz-name i { opacity: .9; margin-inline-end: 8px; }
        .quiz-card {
            border: 0;
            border-radius: 18px;
            box-shadow: 0 12px 34px rgba(49,46,129,.16);
            overflow: hidden;
            font-family: 'Cairo', sans-serif;
        }
        .quiz-card .card-body { padding: 20px 22px; }

        /* شريط حالة علوي: عدّاد + مؤقّت */
        .q-statusbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .q-progress-pill {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff; border-radius: 999px; padding: 8px 18px;
            font-weight: 700; font-size: .95rem;
            box-shadow: 0 4px 12px rgba(99,102,241,.35);
        }
        .q-timer-pill {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff; border-radius: 999px; padding: 8px 20px;
            font-weight: 700; font-size: 1.05rem; min-width: 130px; text-align: center;
            box-shadow: 0 4px 12px rgba(16,185,129,.35);
            transition: background .3s, transform .3s;
        }
        .q-timer-pill.warn { background: linear-gradient(135deg, #f59e0b, #d97706); animation: pulse .8s infinite; }
        .q-timer-pill.danger { background: linear-gradient(135deg, #ef4444, #b91c1c); animation: pulse .6s infinite; }
        @keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.06); } }
        .q-timer-track { height: 8px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin-bottom: 16px; }
        .q-timer-fill { height: 100%; width: 100%; border-radius: 999px;
            background: linear-gradient(90deg, #10b981, #34d399); transition: width 1s linear, background .3s; }
        .q-timer-fill.warn { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .q-timer-fill.danger { background: linear-gradient(90deg, #ef4444, #f87171); }

        /* نقاط تتبّع الإجابات */
        .q-dots-wrap { margin-bottom: 16px; }
        .q-dots { display: flex; flex-wrap: wrap; gap: 7px; }
        .q-dot { width: 11px; height: 11px; border-radius: 50%; background: #cbd5e1; transition: all .25s; }
        .q-dot.answered { background: #10b981; }
        .q-dot.flagged { background: #f59e0b; }
        .q-dot.current { background: #6366f1; transform: scale(1.5); box-shadow: 0 0 0 4px rgba(99,102,241,.22); }
        .q-legend { font-size: .75rem; color: #64748b; margin-top: 6px; }

        /* بطاقة السؤال */
        .question-slide { display: none; }
        .question-slide.active { display: block; animation: slideUp .45s ease; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: none; } }
        .q-card {
            background: #fff; border-radius: 16px; overflow: hidden;
            box-shadow: 0 8px 26px rgba(49,46,129,.12);
            margin-bottom: 18px; border: 1px solid #eef1f8;
        }
        .q-accent { height: 6px; background: linear-gradient(90deg, #6366f1, #8b5cf6, #ec4899); }
        .q-head { display: flex; align-items: center; justify-content: space-between; padding: 16px 18px 0; gap: 10px; }
        .q-num {
            flex: none; width: 46px; height: 46px; border-radius: 14px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff; font-weight: 800; font-size: 1.15rem;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 5px 14px rgba(99,102,241,.4);
        }
        .q-score {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #7c2d12; border-radius: 999px; padding: 5px 14px;
            font-weight: 700; font-size: .85rem; white-space: nowrap;
            box-shadow: 0 3px 10px rgba(245,158,11,.3);
        }
        .q-flag {
            background: none; border: none; font-size: 1.25rem; color: #cbd5e1;
            cursor: pointer; transition: all .18s; padding: 4px 6px;
        }
        .q-flag:hover { color: #f59e0b; transform: scale(1.15); }
        .q-flag.on { color: #f59e0b; }
        .q-title { padding: 12px 18px 6px; font-size: 1.15rem; font-weight: 700; color: #1e293b; line-height: 1.8; }
        .q-body { padding: 8px 18px 20px; }

        /* الخيارات كبطاقات تفاعلية */
        .option-card {
            display: flex; align-items: center; gap: 12px;
            border: 2px solid #e2e8f0; border-radius: 14px;
            background: #fff; padding: 13px 16px; margin-bottom: 11px;
            cursor: pointer; transition: all .18s ease; position: relative;
            font-size: 1.02rem; color: #334155; font-weight: 600;
        }
        .option-card:hover { border-color: #a5b4fc; background: #f5f6ff; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(99,102,241,.15); }
        .option-card input { position: absolute; opacity: 0; pointer-events: none; }
        .opt-dot {
            flex: none; width: 24px; height: 24px; border-radius: 50%;
            border: 2.5px solid #cbd5e1; transition: all .18s ease;
            display: flex; align-items: center; justify-content: center;
        }
        .opt-dot::after { content: ''; width: 11px; height: 11px; border-radius: 50%; background: transparent; transition: all .18s ease; }
        .option-card.selected, .option-card:has(input:checked) {
            border-color: #6366f1; background: #eef2ff; color: #3730a3;
            box-shadow: 0 0 0 3px rgba(99,102,241,.18), 0 6px 18px rgba(99,102,241,.18);
        }
        .option-card.selected .opt-dot, .option-card:has(input:checked) .opt-dot { border-color: #6366f1; background: #6366f1; }
        .option-card.selected .opt-dot::after, .option-card:has(input:checked) .opt-dot::after { background: #fff; }
        .option-card.selected .opt-check, .option-card:has(input:checked) .opt-check { opacity: 1; transform: scale(1); }
        .opt-check { margin-inline-start: auto; color: #6366f1; opacity: 0; transform: scale(.5); transition: all .18s ease; font-size: 1.05rem; }

        /* السؤال المقالي */
        .essay-input {
            width: 100%; border: 2px solid #e2e8f0; border-radius: 14px;
            padding: 13px 16px; font-family: 'Cairo', sans-serif; font-size: 1rem;
            transition: all .18s ease; resize: vertical; background: #f8fafc;
        }
        .essay-input:focus { outline: none; border-color: #6366f1; background: #fff; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }

        /* أزرار التنقل */
        .btn-nav { border-radius: 999px; padding: 11px 28px; font-weight: 700; }
        .btn-next { background: linear-gradient(135deg, #6366f1, #8b5cf6); border: 0; color: #fff;
            box-shadow: 0 6px 16px rgba(99,102,241,.4); transition: all .18s; }
        .btn-next:hover { transform: translateY(-2px); box-shadow: 0 9px 22px rgba(99,102,241,.5); color: #fff; }
        .btn-submit-x { background: linear-gradient(135deg, #10b981, #059669); border: 0; color: #fff;
            box-shadow: 0 6px 16px rgba(16,185,129,.4); transition: all .18s; }
        .btn-submit-x:hover { transform: translateY(-2px); color: #fff; }
        .btn-prev-x { background: #fff; border: 2px solid #cbd5e1; color: #475569; }
        .btn-prev-x:hover { border-color: #94a3b8; color: #1e293b; }

        /* شاشة التمهيد */
        .intro-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 18px; }
        .intro-card {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;
            padding: 14px; text-align: center;
        }
        .intro-card i { font-size: 1.4rem; margin-bottom: 6px; display: block; }
        .intro-card .ic-val { font-weight: 800; font-size: 1.05rem; color: #1e293b; }
        .intro-card .ic-lbl { font-size: .78rem; color: #64748b; margin-top: 3px; }
        .ic-indigo i { color: #6366f1; } .ic-green i { color: #10b981; }
        .ic-amber i { color: #f59e0b; } .ic-pink i { color: #ec4899; }
        .instructions-box {
            background: linear-gradient(135deg, #fffbeb, #fef3c7);
            border: 1px solid #fde68a; border-radius: 14px;
            padding: 14px 18px; margin-bottom: 18px; color: #78350f; line-height: 1.9;
        }
        .instructions-box h6 { font-weight: 800; margin-bottom: 6px; }
        .hint-list { font-size: .85rem; color: #475569; margin-bottom: 18px; line-height: 2; }
        .hint-list i { color: #6366f1; margin-inline-end: 6px; }
        .camera-box {
            background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 14px;
            padding: 14px 18px; margin-bottom: 18px; font-size: .9rem; color: #1e3a8a; line-height: 1.9;
        }
        .start-btn {
            background: linear-gradient(135deg, #10b981, #059669); color: #fff; border: 0;
            border-radius: 999px; padding: 14px 46px; font-weight: 800; font-size: 1.15rem;
            box-shadow: 0 8px 22px rgba(16,185,129,.45); transition: all .18s; width: 100%;
        }
        .start-btn:hover { transform: translateY(-2px); color: #fff; }
        .start-btn:disabled { opacity: .55; transform: none; cursor: not-allowed; }

        /* نتيجة محفوظة */
        .done-box { text-align: center; padding: 42px 10px; }
        .done-box .fa-check-circle { background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

        /* نافذة تأكيد التسليم */
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,.55);
            display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px;
        }
        .modal-overlay.show { display: flex; }
        .confirm-card {
            background: #fff; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,.3);
            max-width: 430px; width: 100%; overflow: hidden; animation: slideUp .3s ease;
        }
        .confirm-head {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff; padding: 16px 20px; font-weight: 800; font-size: 1.1rem;
        }
        .confirm-body { padding: 18px 20px; }
        .sum-row { display: flex; justify-content: space-between; align-items: center;
            padding: 10px 14px; border-radius: 12px; background: #f8fafc; margin-bottom: 8px; font-weight: 700; }
        .sum-row .badge { font-size: .95rem; }

        /* طباعة سجل المحاولات */
        @media print {
            .no-print, .quiz-hero a, nav, footer, .sidebar, .page-header { display: none !important; }
            .quiz-card { box-shadow: none; border: 1px solid #cbd5e1; }
            body { background: #fff !important; }
        }
        @media (max-width: 575px) {
            .quiz-card .card-body { padding: 14px; }
            .q-head, .q-title, .q-body { padding-inline: 14px; }
            .q-timer-pill { min-width: 110px; font-size: .95rem; }
            .btn-nav { width: 100%; margin-bottom: 8px; }
        }
    </style>

    <div class="row">
        <div class="col-md-10 offset-md-1 mb-30">
            <div class="quiz-card card card-statistics h-100">
                <div class="quiz-hero">
                    <span class="quiz-name"><i class="fas fa-file-alt"></i>{{ $quiz->getTranslation('name', 'ar') }}</span>
                    <a href="{{ route('student_exams.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,.22); color:#fff; border-radius:999px; padding:6px 16px;">
                        <i class="fas fa-arrow-right"></i> رجوع
                    </a>
                </div>
                <div class="card-body">

                    @if(session('message'))
                        <div class="alert alert-success">{{ session('message') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @php
                        // أخطاء بدء المحاولة تمر عبر معامل URL (أضمن بعد سلسلة التحويلات)
                        $startErr = [
                            'code'    => 'رمز الوصول غير صحيح. اطلب الرمز من معلمك.',
                            'attempts'=> 'لقد استهلكت جميع محاولات هذا الاختبار (' . $quiz->max_attempts . ').',
                            'camera'  => 'هذا الاختبار يتطلب الموافقة على مراقبة الكاميرا لبدء الأداء.',
                        ][request()->query('err')] ?? null;
                    @endphp
                    @if($startErr)
                        <div class="alert alert-danger">{{ $startErr }}</div>
                    @endif

                    {{-- ==================== شاشة التمهيد ==================== --}}
                    @if($mode === 'intro')
                        @php
                            $timerMode = 'none';
                            if ($quiz->timer_type === 'total' && $quiz->duration_minutes) { $timerMode = 'total'; }
                            elseif ($quiz->timer_type === 'per_question' && $quiz->question_time_seconds) { $timerMode = 'per_question'; }
                        @endphp

                        @if($quiz->questions->isEmpty())
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                لا توجد أسئلة في هذا الاختبار بعد. سيضيفها المعلم قريباً.
                            </div>
                        @elseif($degree && $attemptsLeft === 0)
                            {{-- استُهلك كل المحاولات: النتيجة فقط --}}
                            <div class="done-box">
                                <i class="fas fa-check-circle fa-4x mb-3"></i>
                                <h4>انتهت محاولات هذا الاختبار</h4>
                                <p class="text-muted">لقد أدّيت هذا الاختبار واستهلكت جميع المحاولات ({{ $quiz->max_attempts }}).
                                    @if($quiz->show_answers === 'immediately')
                                        درجتك المسجلة: <strong>{{ $degree->score }}</strong>
                                    @endif
                                </p>
                                <a href="{{ route('student.attempts.history') }}" class="btn btn-nav btn-submit-x">
                                    <i class="fas fa-history"></i> سجل محاولاتي
                                </a>
                            </div>
                        @else
                            <div class="intro-grid">
                                <div class="intro-card ic-indigo">
                                    <i class="fas fa-book"></i>
                                    <div class="ic-val">{{ $quiz->subject ? $quiz->subject->name : '—' }}</div>
                                    <div class="ic-lbl">المادة الدراسية</div>
                                </div>
                                <div class="intro-card ic-pink">
                                    <i class="fas fa-layer-group"></i>
                                    <div class="ic-val">{{ $questionsCount }} سؤال</div>
                                    <div class="ic-lbl">{{ $quiz->random_count ? 'سحب عشوائي من البنك' : 'عدد أسئلة الاختبار' }}</div>
                                </div>
                                <div class="intro-card ic-green">
                                    <i class="fas fa-stopwatch"></i>
                                    <div class="ic-val">
                                        @if($timerMode === 'total')
                                            {{ $quiz->duration_minutes }} دقيقة
                                        @elseif($timerMode === 'per_question')
                                            {{ $quiz->question_time_seconds }} ثانية/سؤال
                                        @else
                                            بلا مؤقّت
                                        @endif
                                    </div>
                                    <div class="ic-lbl">مدة الاختبار</div>
                                </div>
                                <div class="intro-card ic-amber">
                                    <i class="fas fa-redo"></i>
                                    <div class="ic-val">
                                        {{ $attemptsLeft === null ? 'غير محدود' : $attemptsLeft }}
                                    </div>
                                    <div class="ic-lbl">المحاولات المتبقية</div>
                                </div>
                            </div>

                            <div class="instructions-box">
                                <h6><i class="fas fa-clipboard-list"></i> تعليمات الاختبار</h6>
                                @if($quiz->instructions)
                                    {!! nl2br(e($quiz->instructions)) !!}
                                @else
                                    اقرأ كل سؤال بتمعّن قبل الإجابة، وتأكد من الإجابة على جميع الأسئلة قبل التسليم.
                                @endif
                                <div class="hint-list mt-2 mb-0">
                                    @if($timerMode !== 'none')
                                        <div><i class="fas fa-clock"></i> المؤقّت يبدأ عند ضغط «بدء الاختبار» فقط، ولن يتوقف حتى مع إغلاق الصفحة.</div>
                                    @endif
                                    @if(!$quiz->allow_back && $timerMode !== 'none')
                                        <div><i class="fas fa-lock"></i> لا يمكن الرجوع لسؤال سابق — الإجابة تُثبت عند الانتقال.</div>
                                    @endif
                                    @if($quiz->shuffle_questions || $quiz->shuffle_options)
                                        <div><i class="fas fa-random"></i> ترتيب الأسئلة والخيارات مختلف لكل طالب.</div>
                                    @endif
                                    @if($quiz->auto_submit_exits)
                                        <div><i class="fas fa-exclamation-triangle"></i> تنبيه: سيُسلَّم الاختبار تلقائياً إذا غادرت الشاشة {{ $quiz->auto_submit_exits }} مرات.</div>
                                    @endif
                                    <div><i class="fas fa-save"></i> إجاباتك تُحفظ تلقائياً — عند تحديث الصفحة ستستعاد.</div>
                                    @if($quiz->show_answers === 'immediately')
                                        <div><i class="fas fa-eye"></i> ستظهر نتيجتك فوراً بعد التسليم.</div>
                                    @elseif($quiz->show_answers === 'after_teacher')
                                        <div><i class="fas fa-eye-slash"></i> ستظهر نتيجتك بعد أن يسمح المعلم.</div>
                                    @endif
                                </div>
                            </div>

                            @if($degree && $attemptsLeft !== null)
                                <div class="alert alert-info" style="border-radius: 12px;">
                                    <i class="fas fa-info-circle"></i>
                                    نتيجتك السابقة: <strong>{{ $quiz->show_answers === 'immediately' ? $degree->score : '—' }}</strong>
                                    — يمكنك إعادة المحاولة، وستُعتمد درجة المحاولة الأخيرة.
                                </div>
                            @endif

                            <form action="{{ route('student.take_quiz.start', $quiz->id) }}" method="post">
                                @csrf

                                @if(!empty($quiz->access_code))
                                    <div class="form-group">
                                        <label style="font-weight:700"><i class="fas fa-key text-primary"></i> رمز الوصول:</label>
                                        <input type="text" name="access_code" class="form-control" required
                                               style="border-radius:12px; max-width:260px; letter-spacing:3px; font-weight:700; text-align:center"
                                               placeholder="أدخل الرمز من معلمك">
                                    </div>
                                @endif

                                @if($quiz->camera_enabled)
                                    <div class="camera-box">
                                        <label style="font-weight:700; cursor:pointer">
                                            <input type="checkbox" name="camera_consent_check" id="cameraConsent">
                                            أوافق على تفعيل مراقبة الكاميرا أثناء الاختبار
                                        </label>
                                        <div class="mt-1" style="font-size:.8rem; color:#64748b">
                                            سياسة الخصوصية: تُسجَّل الموافقة فقط في سجل الاختبار، ولا تُخزَّن أي صور أو تسجيلات
                                            على النظام. رفضك يمنعك من أداء هذا الاختبار المفعّل به هذا الخيار.
                                        </div>
                                        <input type="hidden" name="camera_consent" id="cameraConsentValue" value="declined">
                                    </div>
                                @endif

                                <button type="submit" class="start-btn" id="startBtn">
                                    <i class="fas fa-play"></i> بدء الاختبار
                                </button>
                            </form>

                            @if($quiz->camera_enabled)
                                <script>
                                    document.getElementById('cameraConsent').addEventListener('change', function () {
                                        document.getElementById('cameraConsentValue').value = this.checked ? 'accepted' : 'declined';
                                        document.getElementById('startBtn').disabled = !this.checked;
                                    });
                                </script>
                            @endif
                        @endif

                    {{-- ==================== مشغّل الأداء ==================== --}}
                    @else
                        @php
                            $timerMode = 'none';
                            if ($quiz->timer_type === 'total' && $quiz->duration_minutes) { $timerMode = 'total'; }
                            elseif ($quiz->timer_type === 'per_question' && $quiz->question_time_seconds) { $timerMode = 'per_question'; }
                            // خيارات السؤال: الـSnapshot المخلوط إن وُجد، وإلا الترتيب الأصلي
                            $optionsOf = function ($question) use ($optionOrder) {
                                if (is_array($optionOrder) && isset($optionOrder[$question->id])) {
                                    return $optionOrder[$question->id];
                                }
                                if ($question->question_type === 'true_false') {
                                    return ['صح', 'خطأ'];
                                }
                                if (!empty($question->options_json) && is_array($question->options_json)) {
                                    return array_values($question->options_json);
                                }
                                return array_values(array_filter(array_map('trim', explode(' - ', (string) $question->answers))));
                            };
                            $isChoice = function ($t) {
                                return in_array($t, ['mcq_single', 'mcq_multiple', 'true_false'], true);
                            };
                            $oneByOne = $timerMode !== 'none';
                        @endphp
                        <form id="quizForm" action="{{ route('student.take_quiz.submit', $quiz->id) }}" method="post">
                            @csrf

                            @if($timerMode !== 'none' && (!$quiz->hide_progress || !$quiz->hide_timer))
                                <div class="q-statusbar">
                                    @if(!$quiz->hide_progress)
                                        <span class="q-progress-pill" id="qProgress">سؤال 1 من {{ $questions->count() }}</span>
                                    @endif
                                    @if(!$quiz->hide_timer)
                                        <span class="q-timer-pill" id="qTimer"><i class="fas fa-stopwatch"></i> —</span>
                                    @endif
                                </div>
                                @if(!$quiz->hide_timer)
                                    <div class="q-timer-track"><div class="q-timer-fill" id="qTimerBar"></div></div>
                                @endif
                            @endif

                            @if(!$quiz->hide_progress)
                                <div class="q-dots-wrap">
                                    <div class="q-dots" id="qDots">
                                        @foreach($questions as $question)
                                            <span class="q-dot{{ $loop->first ? ' current' : '' }}" data-idx="{{ $loop->index }}" title="سؤال {{ $loop->iteration }}"></span>
                                        @endforeach
                                    </div>
                                    <div class="q-legend">
                                        <span><i style="color:#10b981">●</i> مُجاب</span>
                                        <span><i style="color:#f59e0b">●</i> معلّم للمراجعة</span>
                                        <span><i style="color:#6366f1">●</i> الحالي</span>
                                    </div>
                                </div>
                            @endif

                            @foreach($questions as $question)
                                <div class="question-slide{{ (!$oneByOne || $loop->first) ? ' active' : '' }}">
                                    <div class="q-card">
                                        <div class="q-accent"></div>
                                        <div class="q-head">
                                            <span class="q-num">{{ $loop->iteration }}</span>
                                            <div style="display:flex; align-items:center; gap:10px">
                                                <button type="button" class="q-flag" data-qid="{{ $question->id }}"
                                                        title="علّم للمراجعة لاحقاً"><i class="far fa-star"></i></button>
                                                <span class="q-score"><i class="fas fa-star"></i> {{ $question->score }} درجة</span>
                                            </div>
                                        </div>
                                        <div class="q-title">{{ $question->title }}</div>
                                        <div class="q-body">
                                            @if($isChoice($question->question_type))
                                                @foreach($optionsOf($question) as $option)
                                                    <label class="option-card">
                                                        <input type="radio" name="answer_{{ $question->id }}" value="{{ $option }}">
                                                        <span class="opt-dot"></span>
                                                        <span>{{ $option }}</span>
                                                        <i class="fas fa-check-circle opt-check"></i>
                                                    </label>
                                                @endforeach
                                            @else
                                                {{-- سؤال مقالي/إجابة مباشرة: يصححه المعلم يدوياً --}}
                                                <textarea class="essay-input" rows="3"
                                                          name="answer_{{ $question->id }}"
                                                          placeholder="✍️ اكتب إجابتك هنا..."></textarea>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            @if($oneByOne)
                                <div class="d-flex justify-content-between flex-wrap">
                                    @if($quiz->allow_back)
                                        <button type="button" id="qPrevBtn" class="btn btn-nav btn-prev-x" style="visibility:hidden">
                                            <i class="fas fa-arrow-right"></i> السابق
                                        </button>
                                    @else
                                        <span class="badge badge-secondary p-2" style="border-radius:999px">
                                            <i class="fas fa-lock"></i> لا رجوع للسؤال السابق
                                        </span>
                                    @endif
                                    <button type="button" id="qNextBtn" class="btn btn-nav btn-next">
                                        السؤال التالي <i class="fas fa-arrow-left"></i>
                                    </button>
                                    <button type="button" id="qSubmitBtn" class="btn btn-nav btn-submit-x" style="display:none">
                                        <i class="fas fa-paper-plane"></i> تسليم الاختبار
                                    </button>
                                </div>
                            @else
                                <button type="button" id="qSubmitBtn" class="btn btn-nav btn-submit-x btn-lg">
                                    <i class="fas fa-paper-plane"></i> تسليم الاختبار
                                </button>
                            @endif
                        </form>

                        {{-- نافذة تأكيد التسليم --}}
                        <div class="modal-overlay" id="confirmModal">
                            <div class="confirm-card">
                                <div class="confirm-head"><i class="fas fa-clipboard-check"></i> تأكيد تسليم الاختبار</div>
                                <div class="confirm-body">
                                    <div class="sum-row">
                                        <span><i class="fas fa-check-circle" style="color:#10b981"></i> أسئلة مُجابة</span>
                                        <span class="badge badge-success" id="sumAnswered">0</span>
                                    </div>
                                    <div class="sum-row">
                                        <span><i class="fas fa-times-circle" style="color:#ef4444"></i> أسئلة متروكة</span>
                                        <span class="badge badge-danger" id="sumUnanswered">0</span>
                                    </div>
                                    <div class="sum-row">
                                        <span><i class="fas fa-star" style="color:#f59e0b"></i> معلّمة للمراجعة</span>
                                        <span class="badge badge-warning" id="sumFlagged">0</span>
                                    </div>
                                    <div class="d-flex mt-3">
                                        <button type="button" class="btn btn-nav btn-prev-x" id="modalCancelBtn" style="flex:1; margin-inline-end:8px">
                                            <i class="fas fa-arrow-right"></i> مراجعة
                                        </button>
                                        <button type="button" class="btn btn-nav btn-submit-x" id="modalConfirmBtn" style="flex:1">
                                            <i class="fas fa-paper-plane"></i> تسليم الآن
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <script>
                            (function () {
                                var CFG = {!! json_encode([
                                    'attemptId'      => $attempt->id,
                                    'attemptNumber'  => $attempt->attempt_number,
                                    'timerMode'      => $timerMode,           // total | per_question | none
                                    'perSeconds'     => (int) ($quiz->question_time_seconds ?? 0),
                                    'deadline'       => $deadlineEpoch,       // epoch أو null
                                    'serverNow'      => $serverNow,
                                    'hideProgress'   => (bool) $quiz->hide_progress,
                                    'autoSubmitExits'=> $quiz->auto_submit_exits ? (int) $quiz->auto_submit_exits : 0,
                                    'total'          => $questions->count(),
                                    'savedAnswers'   => (object) $savedAnswers,
                                    'urls'           => [
                                        'heartbeat' => route('student.attempt.heartbeat', $attempt->id),
                                        'event'     => route('student.attempt.event', $attempt->id),
                                        'history'   => route('student.attempts.history'),
                                    ],
                                ]) !!};

                                var token = document.querySelector('#quizForm input[name="_token"]').value;
                                var slides = Array.prototype.slice.call(document.querySelectorAll('.question-slide'));
                                var dots = CFG.hideProgress ? [] : Array.prototype.slice.call(document.querySelectorAll('.q-dot'));
                                var qids = slides.map(function (s) {
                                    var inp = s.querySelector('[name^="answer_"]');
                                    return inp ? inp.name.replace('answer_', '') : null;
                                });

                                var answers = {}, times = {}, flagged = {}, idx = 0;
                                var submitted = false;
                                var focusedQid = null;
                                var clockOffset = CFG.serverNow ? (CFG.serverNow - Date.now() / 1000) : 0;
                                var now = function () { return Date.now() / 1000 + clockOffset; };
                                var remaining = CFG.deadline ? Math.max(0, CFG.deadline - now()) : null;
                                var perLeft = CFG.perSeconds;

                                var timerBox = document.getElementById('qTimer');
                                var timerBar = document.getElementById('qTimerBar');
                                var progress = document.getElementById('qProgress');
                                var nextBtn = document.getElementById('qNextBtn');
                                var prevBtn = document.getElementById('qPrevBtn');
                                var submitBtn = document.getElementById('qSubmitBtn');
                                var form = document.getElementById('quizForm');
                                var modal = document.getElementById('confirmModal');

                                // ======== استعادة الحفظ التلقائي (LocalStorage ثم الخادم) ========
                                var LS = 'exam_attempt_' + CFG.attemptId;
                                try {
                                    var saved = JSON.parse(localStorage.getItem(LS) || 'null');
                                    if (saved && saved.answers) {
                                        answers = saved.answers || {};
                                        times = saved.times || {};
                                        flagged = saved.flagged || {};
                                        if (typeof saved.idx === 'number') idx = saved.idx;
                                    }
                                } catch (e) { /* تخزين غير متاح */ }
                                // الخادم مرجع للإجابات إن لم يوجد حفظ محلي أحدث
                                Object.keys(CFG.savedAnswers).forEach(function (k) {
                                    if (!(k in answers)) answers[k] = CFG.savedAnswers[k];
                                });

                                function saveLocal() {
                                    try {
                                        localStorage.setItem(LS, JSON.stringify(
                                            {answers: answers, times: times, flagged: flagged, idx: idx}));
                                    } catch (e) { /* تجاهل */ }
                                }

                                function applyAnswers() {
                                    slides.forEach(function (s, i) {
                                        var qid = qids[i];
                                        var radios = s.querySelectorAll('input[type=radio]');
                                        var text = s.querySelector('textarea');
                                        if (radios.length) {
                                            radios.forEach(function (r) { r.checked = (answers[qid] === r.value); });
                                        }
                                        if (text) text.value = answers[qid] || '';
                                    });
                                    markSelected();
                                    updateDots();
                                }

                                function isAnswered(i) {
                                    var a = answers[qids[i]];
                                    return typeof a === 'string' && a.trim() !== '';
                                }

                                function updateDots() {
                                    dots.forEach(function (d, i) {
                                        d.classList.toggle('answered', isAnswered(i));
                                        d.classList.toggle('flagged', !!flagged[qids[i]]);
                                        if (CFG.timerMode !== 'none') {
                                            d.classList.toggle('current', i === idx);
                                        }
                                    });
                                }

                                function markSelected() {
                                    slides.forEach(function (s, i) {
                                        var qid = qids[i];
                                        s.querySelectorAll('.option-card').forEach(function (card) {
                                            var inp = card.querySelector('input');
                                            card.classList.toggle('selected', !!inp && answers[qid] === inp.value);
                                        });
                                        var star = s.querySelector('.q-flag');
                                        if (star) {
                                            star.classList.toggle('on', !!flagged[qid]);
                                            star.innerHTML = flagged[qid] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        }
                                    });
                                }

                                function captureAnswers() {
                                    slides.forEach(function (s, i) {
                                        var qid = qids[i];
                                        var checked = s.querySelector('input[type=radio]:checked');
                                        var text = s.querySelector('textarea');
                                        answers[qid] = checked ? checked.value : (text ? text.value.trim() : '');
                                    });
                                    saveLocal();
                                }

                                // ======== المؤقّتات ========
                                function fmt(sec) {
                                    var m = Math.floor(sec / 60), s = sec % 60;
                                    return (m > 0 ? m + ':' + (s < 10 ? '0' : '') + s : s + ' ث');
                                }

                                function paintTimer(left, totalSec) {
                                    if (!timerBox) return;
                                    timerBox.innerHTML = '<i class="fas fa-stopwatch"></i> ' + fmt(left);
                                    if (timerBar) timerBar.style.width = Math.max(0, (left / totalSec) * 100) + '%';
                                    timerBox.classList.remove('warn', 'danger');
                                    if (timerBar) timerBar.classList.remove('warn', 'danger');
                                    if (left <= 5) { timerBox.classList.add('danger'); if (timerBar) timerBar.classList.add('danger'); }
                                    else if (left <= 10) { timerBox.classList.add('warn'); if (timerBar) timerBar.classList.add('warn'); }
                                }

                                function render() {
                                    if (CFG.timerMode !== 'none') {
                                        slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
                                        if (progress) progress.textContent = 'سؤال ' + (idx + 1) + ' من ' + CFG.total;
                                        if (prevBtn) prevBtn.style.visibility = (idx === 0) ? 'hidden' : 'visible';
                                        if (nextBtn) nextBtn.style.display = (idx === CFG.total - 1) ? 'none' : '';
                                        if (submitBtn) submitBtn.style.display = (idx === CFG.total - 1) ? '' : 'none';
                                    }
                                    updateDots();
                                }

                                function advance(auto) {
                                    if (submitted) return;
                                    if (idx < CFG.total - 1) {
                                        idx++;
                                        render();
                                        perLeft = CFG.perSeconds;
                                        saveLocal();
                                    } else {
                                        if (auto) { doSubmit(); }
                                        else { openConfirm(); }
                                    }
                                }

                                // ======== التسليم ========
                                function doSubmit() {
                                    if (submitted) return;
                                    submitted = true;
                                    captureAnswers();
                                    stopAll();
                                    form.submit();
                                }

                                function openConfirm() {
                                    captureAnswers();
                                    var ans = 0, unans = 0, flg = 0;
                                    for (var i = 0; i < CFG.total; i++) {
                                        if (isAnswered(i)) ans++; else unans++;
                                        if (flagged[qids[i]]) flg++;
                                    }
                                    document.getElementById('sumAnswered').textContent = ans;
                                    document.getElementById('sumUnanswered').textContent = unans;
                                    document.getElementById('sumFlagged').textContent = flg;
                                    modal.classList.add('show');
                                }

                                // ======== الشبكة: نبض + أحداث ========
                                function post(url, fields, beacon) {
                                    var fd = new FormData();
                                    fd.append('_token', token);
                                    Object.keys(fields).forEach(function (k) {
                                        fd.append(k, typeof fields[k] === 'object' ? JSON.stringify(fields[k]) : fields[k]);
                                    });
                                    if (beacon && navigator.sendBeacon) {
                                        navigator.sendBeacon(url, fd);
                                        return null;
                                    }
                                    return fetch(url, {method: 'POST', body: fd, keepalive: true})
                                        .then(function (r) { return r.json(); })
                                        .catch(function () { return null; });
                                }

                                function heartbeat() {
                                    if (submitted) return;
                                    captureAnswers();
                                    post(CFG.urls.heartbeat, {answers: answers, idx: idx, times: times})
                                        .then(function (res) {
                                            if (res && res.status === 'submitted') {
                                                submitted = true;
                                                stopAll();
                                                location.href = CFG.urls.history;
                                            }
                                        });
                                }

                                function integrityEvent(type) {
                                    if (submitted) return;
                                    post(CFG.urls.event, {type: type}).then(function (res) {
                                        if (res && res.auto_submitted) {
                                            submitted = true;
                                            stopAll();
                                            alert('تم تسليم اختبارك تلقائياً: تجاوزت الحد المسموح للخروج من الشاشة (' + CFG.autoSubmitExits + ' مرات).');
                                            location.href = CFG.urls.history;
                                        }
                                    });
                                }

                                var timerId = null;
                                function stopAll() { if (timerId) { clearInterval(timerId); timerId = null; } }

                                stopAll();
                                timerId = setInterval(function () {
                                    // الوقت المستغرق لكل سؤال (للتحليلات) — للسؤال الظاهر/المُركَّز فقط
                                    if (document.visibilityState === 'visible') {
                                        var qid = CFG.timerMode !== 'none' ? qids[idx] : (focusedQid || qids[idx]);
                                        if (qid) times[qid] = (times[qid] || 0) + 1;
                                    }

                                    if (CFG.timerMode === 'total' && remaining !== null) {
                                        remaining = Math.max(0, CFG.deadline - now());
                                        paintTimer(Math.ceil(remaining), Math.max(1, CFG.deadline - CFG.serverNow));
                                        if (remaining <= 0) { doSubmit(); return; }
                                    }
                                    if (CFG.timerMode === 'per_question') {
                                        perLeft--;
                                        paintTimer(perLeft, CFG.perSeconds);
                                        if (perLeft <= 0) { advance(true); return; }
                                    }
                                }, 1000);

                                setInterval(heartbeat, 15000);

                                document.addEventListener('visibilitychange', function () {
                                    integrityEvent(document.visibilityState === 'hidden' ? 'exit' : 'return');
                                });

                                // ======== أحداث الواجهة ========
                                form.addEventListener('change', function () {
                                    captureAnswers();
                                    markSelected();
                                    updateDots();
                                });
                                form.addEventListener('input', function (e) {
                                    captureAnswers();
                                    updateDots();
                                });
                                form.addEventListener('focusin', function (e) {
                                    var slide = e.target.closest('.question-slide');
                                    if (slide) {
                                        var i = slides.indexOf(slide);
                                        focusedQid = i >= 0 ? qids[i] : null;
                                    }
                                });

                                slides.forEach(function (s, i) {
                                    var star = s.querySelector('.q-flag');
                                    if (star) {
                                        star.addEventListener('click', function () {
                                            flagged[qids[i]] = !flagged[qids[i]];
                                            markSelected();
                                            updateDots();
                                            saveLocal();
                                        });
                                    }
                                });

                                if (nextBtn) nextBtn.addEventListener('click', function () { advance(false); });
                                if (prevBtn) prevBtn.addEventListener('click', function () {
                                    if (idx > 0) {
                                        idx--;
                                        render();
                                        perLeft = CFG.perSeconds;
                                        saveLocal();
                                    }
                                });

                                if (submitBtn) submitBtn.addEventListener('click', openConfirm);

                                document.getElementById('modalCancelBtn').addEventListener('click', function () {
                                    modal.classList.remove('show');
                                });
                                document.getElementById('modalConfirmBtn').addEventListener('click', doSubmit);

                                // حماية من التسليم المزدوج
                                form.addEventListener('submit', function () {
                                    if (submitted) return false;
                                    submitted = true;
                                    stopAll();
                                    try { localStorage.removeItem(LS); } catch (e) {}
                                    return true;
                                });

                                // تحذير قبل إغلاق الصفحة أثناء المحاولة
                                window.addEventListener('beforeunload', function (e) {
                                    if (!submitted) {
                                        e.preventDefault();
                                        e.returnValue = '';
                                        return '';
                                    }
                                });

                                // الاستعادة أولاً ثم النبض — حتى لا يمسح captureAnswers
                                // الإجابات المستعادة من الحفظ التلقائي
                                markSelected();
                                applyAnswers();
                                if (CFG.timerMode === 'total' && remaining !== null) {
                                    paintTimer(Math.ceil(remaining), Math.max(1, CFG.deadline - CFG.serverNow));
                                }
                                render();
                                heartbeat();
                            })();
                        </script>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
