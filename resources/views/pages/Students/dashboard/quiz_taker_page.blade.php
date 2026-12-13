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
        .q-dots { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 16px; }
        .q-dot { width: 11px; height: 11px; border-radius: 50%; background: #cbd5e1; transition: all .25s; }
        .q-dot.answered { background: #10b981; }
        .q-dot.current { background: #6366f1; transform: scale(1.5); box-shadow: 0 0 0 4px rgba(99,102,241,.22); }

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

        /* نتيجة محفوظة */
        .done-box { text-align: center; padding: 42px 10px; }
        .done-box .fa-check-circle { background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        @media (max-width: 575px) {
            .quiz-card .card-body { padding: 14px; }
            .q-head, .q-title, .q-body { padding-inline: 14px; }
            .q-timer-pill { min-width: 110px; font-size: .95rem; }
            .btn-nav { width: 100%; margin-bottom: 8px; }
        }
    </style>
@endsection

@section('content')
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

                    @if($degree)
                        {{-- نتيجة محفوظة: المعلم يعيد فتح الاختبار من لوحته عند الحاجة --}}
                        <div class="done-box">
                            <i class="fas fa-check-circle fa-4x mb-3"></i>
                            <h4>لقد أدّيت هذا الاختبار</h4>
                            <p class="text-muted">درجتك المسجلة: <strong>{{ $degree->score }}</strong>
                                @if($degree->note)
                                    <br><small class="text-warning">{{ $degree->note }}</small>
                                @endif
                            </p>
                            <a href="{{ route('student_exams.index') }}" class="btn btn-submit-x btn-nav">
                                <i class="fas fa-list"></i> عودة لقائمة الاختبارات
                            </a>
                        </div>
                    @elseif($quiz->questions->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            لا توجد أسئلة في هذا الاختبار بعد. سيضيفها المعلم قريباً.
                        </div>
                    @else
                        @php
                            $perQuestion = (int) ($quiz->question_time_seconds ?? 0);
                            // خيارات السؤال: true_false → صح/خطأ، وإلا options_json
                            // إن وُجد، وإلا من الحقل answers مفصولة بـ" - ".
                            $optionsOf = function ($question) {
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
                        @endphp
                        <form id="quizForm" action="{{ route('student.take_quiz.submit', $quiz->id) }}" method="post">
                            @csrf

                            @if($perQuestion > 0)
                                {{-- ======== وضع مؤقّت السؤال: سؤال واحد في كل مرة مع انتقال تلقائي ======== --}}
                                <div class="q-statusbar">
                                    <span class="q-progress-pill" id="qProgress">سؤال 1 من {{ $quiz->questions->count() }}</span>
                                    <span class="q-timer-pill" id="qTimer"><i class="fas fa-stopwatch"></i> {{ $perQuestion }} ثانية</span>
                                </div>
                                <div class="q-timer-track"><div class="q-timer-fill" id="qTimerBar"></div></div>
                            @endif

                            {{-- نقاط تتبّع الإجابات --}}
                            <div class="q-dots" id="qDots">
                                @foreach($quiz->questions as $question)
                                    <span class="q-dot{{ $loop->first ? ' current' : '' }}" data-idx="{{ $loop->index }}" title="سؤال {{ $loop->iteration }}"></span>
                                @endforeach
                            </div>

                            @foreach($quiz->questions as $question)
                                <div class="question-slide{{ ($perQuestion === 0 || $loop->first) ? ' active' : '' }}">
                                    <div class="q-card">
                                        <div class="q-accent"></div>
                                        <div class="q-head">
                                            <span class="q-num">{{ $loop->iteration }}</span>
                                            <span class="q-score"><i class="fas fa-star"></i> {{ $question->score }} درجة</span>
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

                            @if($perQuestion > 0)
                                <div class="d-flex justify-content-between flex-wrap">
                                    <button type="button" id="qPrevBtn" class="btn btn-nav btn-prev-x" style="visibility:hidden">
                                        <i class="fas fa-arrow-right"></i> السابق
                                    </button>
                                    <button type="button" id="qNextBtn" class="btn btn-nav btn-next">
                                        السؤال التالي <i class="fas fa-arrow-left"></i>
                                    </button>
                                    <button type="submit" id="qSubmitBtn" class="btn btn-nav btn-submit-x" style="display:none">
                                        <i class="fas fa-paper-plane"></i> تسليم الاختبار
                                    </button>
                                </div>
                            @else
                                <button type="submit" class="btn btn-nav btn-submit-x btn-lg">
                                    <i class="fas fa-paper-plane"></i> تسليم الاختبار
                                </button>
                            @endif
                        </form>

                        @if($perQuestion > 0)
                            <script>
                                (function () {
                                    var PER = {{ $perQuestion }};
                                    var total = {{ $quiz->questions->count() }};
                                    var slides = Array.prototype.slice.call(document.querySelectorAll('.question-slide'));
                                    var dots = Array.prototype.slice.call(document.querySelectorAll('.q-dot'));
                                    var idx = 0, left = PER, timerId = null, submitted = false;

                                    var timerBox = document.getElementById('qTimer');
                                    var timerBar = document.getElementById('qTimerBar');
                                    var progress = document.getElementById('qProgress');
                                    var nextBtn = document.getElementById('qNextBtn');
                                    var prevBtn = document.getElementById('qPrevBtn');
                                    var submitBtn = document.getElementById('qSubmitBtn');
                                    var form = document.getElementById('quizForm');

                                    function isAnswered(i) {
                                        var s = slides[i];
                                        return !!s.querySelector('input:checked') ||
                                               (s.querySelector('textarea') || { value: '' }).value.trim() !== '';
                                    }

                                    function updateDots() {
                                        dots.forEach(function (d, i) {
                                            d.classList.toggle('answered', isAnswered(i));
                                            d.classList.toggle('current', i === idx);
                                        });
                                    }

                                    function markSelected() {
                                        slides.forEach(function (s) {
                                            s.querySelectorAll('.option-card').forEach(function (card) {
                                                card.classList.toggle('selected', !!card.querySelector('input:checked'));
                                            });
                                        });
                                    }

                                    function render() {
                                        slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
                                        progress.textContent = 'سؤال ' + (idx + 1) + ' من ' + total;
                                        prevBtn.style.visibility = (idx === 0) ? 'hidden' : 'visible';
                                        nextBtn.style.display = (idx === total - 1) ? 'none' : '';
                                        submitBtn.style.display = (idx === total - 1) ? '' : 'none';
                                        updateDots();
                                    }

                                    function paint() {
                                        timerBox.innerHTML = '<i class="fas fa-stopwatch"></i> ' + left + ' ثانية';
                                        timerBar.style.width = Math.max(0, (left / PER) * 100) + '%';
                                        timerBox.classList.remove('warn', 'danger');
                                        timerBar.classList.remove('warn', 'danger');
                                        if (left <= 5) {
                                            timerBox.classList.add('danger');
                                            timerBar.classList.add('danger');
                                        } else if (left <= 10) {
                                            timerBox.classList.add('warn');
                                            timerBar.classList.add('warn');
                                        }
                                    }

                                    function stopTimer() { if (timerId) { clearInterval(timerId); timerId = null; } }

                                    function startTimer() {
                                        stopTimer();
                                        left = PER;
                                        paint();
                                        timerId = setInterval(function () {
                                            left--;
                                            paint();
                                            if (left <= 0) {
                                                stopTimer();
                                                advance(true); // انتهاء الوقت → انتقال تلقائي
                                            }
                                        }, 1000);
                                    }

                                    function advance(auto) {
                                        if (submitted) return;
                                        stopTimer();
                                        if (idx < total - 1) {
                                            idx++;
                                            render();
                                            startTimer();
                                        } else {
                                            // آخر سؤال: تسليم فوري (انتهى وقته أو ضغط تسليم)
                                            submitted = true;
                                            if (auto) {
                                                timerBox.innerHTML = '<i class="fas fa-hourglass-end"></i> انتهى الوقت — جارٍ التسليم';
                                            }
                                            form.submit();
                                        }
                                    }

                                    nextBtn.addEventListener('click', function () { advance(false); });
                                    prevBtn.addEventListener('click', function () {
                                        if (idx > 0) {
                                            stopTimer();
                                            idx--;
                                            render();
                                            startTimer();
                                        }
                                    });

                                    // تمييز الخيار المختار + تحديث نقاط التتبّع
                                    form.addEventListener('change', function () { markSelected(); updateDots(); });
                                    form.addEventListener('input', function () { updateDots(); });

                                    // حماية من التسليم المزدوج
                                    form.addEventListener('submit', function () {
                                        if (submitted) return false;
                                        submitted = true;
                                        stopTimer();
                                        return true;
                                    });

                                    markSelected();
                                    render();
                                    startTimer();
                                })();
                            </script>
                        @else
                            {{-- وضع بلا مؤقّت: تمييز الخيارات + نقاط التتبّع فقط --}}
                            <script>
                                (function () {
                                    var slides = Array.prototype.slice.call(document.querySelectorAll('.question-slide'));
                                    var dots = Array.prototype.slice.call(document.querySelectorAll('.q-dot'));
                                    var form = document.getElementById('quizForm');

                                    function isAnswered(i) {
                                        var s = slides[i];
                                        return !!s.querySelector('input:checked') ||
                                               (s.querySelector('textarea') || { value: '' }).value.trim() !== '';
                                    }

                                    function updateDots() {
                                        dots.forEach(function (d, i) {
                                            d.classList.toggle('answered', isAnswered(i));
                                        });
                                    }

                                    function markSelected() {
                                        slides.forEach(function (s) {
                                            s.querySelectorAll('.option-card').forEach(function (card) {
                                                card.classList.toggle('selected', !!card.querySelector('input:checked'));
                                            });
                                        });
                                    }

                                    form.addEventListener('change', function () { markSelected(); updateDots(); });
                                    form.addEventListener('input', function () { updateDots(); });

                                    markSelected();
                                    updateDots();
                                })();
                            </script>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@append
@section('js')
    @toastr_js
    @toastr_render
@endsection
