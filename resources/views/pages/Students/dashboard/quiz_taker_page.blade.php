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
    <div class="row">
        <div class="col-md-10 offset-md-1 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-success text-white">
                    <a href="{{ route('student_exams.index') }}" class="btn btn-sm btn-light ml-2">
                        <i class="fas fa-arrow-right"></i> رجوع
                    </a>
                    <span style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-file-alt"></i>
                        اختبار: {{ $quiz->getTranslation('name', 'ar') }}
                    </span>
                </div>
                <div class="card-body" style="font-family: 'Cairo', sans-serif;">

                    @if(session('message'))
                        <div class="alert alert-success">{{ session('message') }}</div>
                    @endif

                    @if($degree)
                        {{-- نتيجة محفوظة: المعلم يعيد فتح الاختبار من لوحته عند الحاجة --}}
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <h4>لقد أدّيت هذا الاختبار</h4>
                            <p class="text-muted">درجتك المسجلة: <strong>{{ $degree->score }}</strong>
                                @if($degree->note)
                                    <br><small class="text-warning">{{ $degree->note }}</small>
                                @endif
                            </p>
                            <a href="{{ route('student_exams.index') }}" class="btn btn-success">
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
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                                    <span class="badge badge-primary p-2" id="qProgress">سؤال 1 من {{ $quiz->questions->count() }}</span>
                                    <div id="qTimer" class="badge p-2"
                                         style="font-size: 1.1rem; background:#eef2ff; color:#1d4ed8; min-width:110px; text-align:center">
                                        <i class="fas fa-stopwatch"></i> {{ $perQuestion }} ثانية
                                    </div>
                                </div>
                                <div class="progress mb-3" style="height: 6px;">
                                    <div id="qTimerBar" class="progress-bar bg-primary" role="progressbar"
                                         style="width: 100%; transition: width 1s linear;"></div>
                                </div>
                            @endif

                            @foreach($quiz->questions as $question)
                                <div class="card mb-3 question-slide"
                                     @if($perQuestion > 0 && !$loop->first) style="display:none" @endif>
                                    <div class="card-body">
                                        <h5 class="mb-3">
                                            {{ $loop->iteration }}. {{ $question->title }}
                                            <span class="badge badge-info float-left">{{ $question->score }} درجة</span>
                                        </h5>
                                        @if($isChoice($question->question_type))
                                            @foreach($optionsOf($question) as $option)
                                                <div class="form-check mb-2">
                                                    <label class="form-check-label"
                                                           style="font-size: 1.05rem; cursor: pointer">
                                                        <input class="form-check-input" type="radio"
                                                               name="answer_{{ $question->id }}"
                                                               value="{{ $option }}">
                                                        {{ $option }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        @else
                                            {{-- سؤال مقالي/إجابة مباشرة: يصححه المعلم يدوياً --}}
                                            <textarea class="form-control" rows="3"
                                                      name="answer_{{ $question->id }}"
                                                      placeholder="اكتب إجابتك هنا..."></textarea>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            @if($perQuestion > 0)
                                <div class="d-flex justify-content-between">
                                    <button type="button" id="qPrevBtn" class="btn btn-outline-secondary"
                                            style="visibility:hidden">
                                        <i class="fas fa-arrow-right"></i> السابق
                                    </button>
                                    <button type="button" id="qNextBtn" class="btn btn-primary btn-lg">
                                        السؤال التالي <i class="fas fa-arrow-left"></i>
                                    </button>
                                    <button type="submit" id="qSubmitBtn" class="btn btn-success btn-lg" style="display:none">
                                        <i class="fas fa-paper-plane"></i> تسليم الاختبار
                                    </button>
                                </div>
                            @else
                                <button type="submit" class="btn btn-success btn-lg">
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
                                    var idx = 0, left = PER, timerId = null, submitted = false;

                                    var timerBox = document.getElementById('qTimer');
                                    var timerBar = document.getElementById('qTimerBar');
                                    var progress = document.getElementById('qProgress');
                                    var nextBtn = document.getElementById('qNextBtn');
                                    var prevBtn = document.getElementById('qPrevBtn');
                                    var submitBtn = document.getElementById('qSubmitBtn');
                                    var form = document.getElementById('quizForm');

                                    function render() {
                                        slides.forEach(function (s, i) { s.style.display = (i === idx) ? '' : 'none'; });
                                        progress.textContent = 'سؤال ' + (idx + 1) + ' من ' + total;
                                        prevBtn.style.visibility = (idx === 0) ? 'hidden' : 'visible';
                                        nextBtn.style.display = (idx === total - 1) ? 'none' : '';
                                        submitBtn.style.display = (idx === total - 1) ? '' : 'none';
                                    }

                                    function paint() {
                                        timerBox.innerHTML = '<i class="fas fa-stopwatch"></i> ' + left + ' ثانية';
                                        timerBar.style.width = Math.max(0, (left / PER) * 100) + '%';
                                        if (left <= 10) {
                                            timerBox.style.background = '#fee2e2';
                                            timerBox.style.color = '#b91c1c';
                                            timerBar.classList.remove('bg-primary');
                                            timerBar.classList.add('bg-danger');
                                        } else {
                                            timerBox.style.background = '#eef2ff';
                                            timerBox.style.color = '#1d4ed8';
                                            timerBar.classList.add('bg-primary');
                                            timerBar.classList.remove('bg-danger');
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

                                    // حماية من التسليم المزدوج
                                    form.addEventListener('submit', function () {
                                        if (submitted) return false;
                                        submitted = true;
                                        stopTimer();
                                        return true;
                                    });

                                    render();
                                    startTimer();
                                })();
                            </script>
                        @endif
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
