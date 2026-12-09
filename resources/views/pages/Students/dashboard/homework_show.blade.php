@extends('layouts.master')

@section('css')
    @toastr_css
    @section('title')
        تفاصيل الواجب
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        تفاصيل الواجب
    @stop
@endsection

@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">
                    <a href="{{ url('/en/my_homework') }}" class="btn btn-secondary btn-sm mb-3">
                        <i class="fas fa-arrow-right"></i> رجوع للقائمة
                    </a>

                    @if(session('message'))
                        <div class="alert alert-success">{{ session('message') }}</div>
                    @endif
                    @if(session('info'))
                        <div class="alert alert-info">{{ session('info') }}</div>
                    @endif

                    {{-- ===== بطاقة تفاصيل الواجب ===== --}}
                    <div class="card mb-4">
                        <div class="card-header alert-info">
                            <h4 class="mb-0" style="font-family: 'Cairo', sans-serif">
                                {{ $homework->getTranslation('title', 'ar') }}
                            </h4>
                        </div>
                        <div class="card-body" style="font-family: 'Cairo', sans-serif">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>المادة:</strong>
                                    {{ $homework->subject ? $homework->subject->getTranslation('name', 'ar') : '-' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>المعلم:</strong>
                                    {{ $homework->teacher ? $homework->teacher->getTranslation('name', 'ar') : '-' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>الدرجة:</strong>
                                    @if($homework->is_graded)
                                        <span class="badge badge-warning">{{ $homework->score }}</span>
                                    @else
                                        <span class="badge badge-secondary">غير مقيّن بدرجة</span>
                                    @endif
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong>تاريخ التسليم:</strong>
                                    <span style="color: {{ $homework->due_date && \Carbon\Carbon::parse($homework->due_date)->lt(now()) ? '#dc3545' : '#28a745' }}">
                                        {{ $homework->due_date ?: '-' }}
                                    </span>
                                </div>
                                <div class="col-md-4">
                                    <strong>النوع:</strong>
                                    @php $typeMap = ['file' => 'ملف', 'image' => 'صورة', 'question' => 'أسئلة تفاعلية']; @endphp
                                    {{ $typeMap[$homework->type] ?? $homework->type }}
                                </div>
                            </div>

                            @if($homework->getTranslation('description', 'ar'))
                                <div class="mb-3">
                                    <strong>التعليمات:</strong>
                                    <p class="mt-1">{!! nl2br(e($homework->getTranslation('description', 'ar'))) !!}</p>
                                </div>
                            @endif

                            @if(in_array($homework->type, ['file','image']) && $homework->file_name)
                                <div class="mb-3">
                                    <a href="{{ url('/en/student_homework_download/' . $homework->file_name) }}"
                                       class="btn btn-success" target="_blank">
                                        <i class="fas fa-download"></i> تنزيل ملف الواجب
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ===== حالة التسليم + شاشة النتيجة ===== --}}
                    @if($submission)
                        <div class="card mb-4">
                            <div class="card-header alert-{{ $submission->status === 'graded' ? 'success' : ($submission->status === 'needs_review' ? 'warning' : 'info') }}">
                                <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">
                                    @if($submission->status === 'graded')
                                        <i class="fas fa-check-circle"></i> تم التسليم والتقييم
                                    @elseif($submission->status === 'needs_review')
                                        <i class="fas fa-clock"></i> تم التسليم — بانتظار تقييم المعلم
                                    @else
                                        <i class="fas fa-check"></i> تم التسليم
                                    @endif
                                </h5>
                            </div>
                            <div class="card-body" style="font-family: 'Cairo', sans-serif">
                                @if($homework->is_graded && $submission->score !== null)
                                    {{-- شريط درجة بصري --}}
                                    @php
                                        $got = (float) $submission->score;
                                        $mx  = (float) ($submission->max_score ?: ($homework->score ?: 1));
                                        $pct = $mx > 0 ? round($got / $mx * 100) : 0;
                                    @endphp
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="display-4 mr-3" style="color:{{ $pct >= 50 ? '#28a745' : '#dc3545' }}">
                                            {{ rtrim(rtrim(number_format($got, 2), '0'), '.') }}
                                        </div>
                                        <div class="text-muted" style="font-size:1.1rem">/ {{ rtrim(rtrim(number_format($mx, 2), '0'), '.') }} درجة</div>
                                    </div>
                                    <div class="progress mb-3" style="height: 12px;">
                                        <div class="progress-bar progress-bar-striped {{ $pct >= 80 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                             style="width: {{ min(100, max(0, $pct)) }}%"></div>
                                    </div>
                                @endif

                                {{-- تصحيح كل سؤال (عندما يكون الواجب من نوع أسئلة ومقيّم) --}}
                                @if($homework->type === 'question' && $homework->is_graded && $submission->status === 'graded')
                                    @php $studentAnswers = $submission->answers ?: []; @endphp
                                    <h6 class="mt-3 mb-2">مراجعة الإجابات:</h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm" style="text-align:right">
                                            <thead>
                                                <tr>
                                                    <th style="width:40px">#</th>
                                                    <th>السؤال</th>
                                                    <th>إجابتك</th>
                                                    <th>الإجابة الصحيحة</th>
                                                    <th style="width:90px">النتيجة</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($homework->questions as $idx => $q)
                                                    @php
                                                        $my = trim((string) ($studentAnswers[$q->id] ?? ''));
                                                        $isChoice = in_array($q->question_type, ['mcq_single','true_false'], true);
                                                        if ($isChoice && $my !== '') {
                                                            $correct = array_map('mb_strtolower', array_map('trim', $q->correct_array));
                                                            $ok = in_array(mb_strtolower($my), $correct, true);
                                                        } else {
                                                            $ok = false; // مقالي/متروك = بانتظار/خطأ
                                                        }
                                                        $correctText = $isChoice ? ($q->correct_array[0] ?? '-') : '— (تقييم المعلم)';
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $idx + 1 }}</td>
                                                        <td>{{ $q->title }}</td>
                                                        <td>{{ $my !== '' ? $my : '— بدون إجابة' }}</td>
                                                        <td class="text-success"><strong>{{ $correctText }}</strong></td>
                                                        <td class="text-center">
                                                            @if($isChoice)
                                                                @if($my === '')
                                                                    <span class="badge badge-secondary">متروك</span>
                                                                @elseif($ok)
                                                                    <span class="badge badge-success"><i class="fas fa-check"></i> صح</span>
                                                                @else
                                                                    <span class="badge badge-danger"><i class="fas fa-times"></i> خطأ</span>
                                                                @endif
                                                            @else
                                                                <span class="badge badge-info">يدوي</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif

                                @if($submission->teacher_feedback)
                                    <div class="alert alert-light">
                                        <strong>ملاحظة المعلم:</strong> {{ $submission->teacher_feedback }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        {{-- ===== نموذج التسليم ===== --}}
                        @if(in_array($homework->type, ['file','image']))
                            <div class="card">
                                <div class="card-header alert-primary">
                                    <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">رفع إجابتك</h5>
                                </div>
                                <div class="card-body" style="font-family: 'Cairo', sans-serif">
                                    <p class="text-muted">نزّل ملف الواجب، أجب عليه، ثم ارفع صورة/ملف إجابتك.</p>
                                    <form action="{{ route('student.homework.submit', $homework->id) }}"
                                          method="post" enctype="multipart/form-data">
                                        @csrf
                                        <div class="form-group">
                                            <label>ملف الإجابة (صورة/PDF/Word — حتى 10 ميغابايت)</label>
                                            <input type="file" name="answer_file" class="form-control" accept="image/*,.pdf,.doc,.docx" required>
                                        </div>
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-paper-plane"></i> تسليم الإجابة
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @elseif($homework->type === 'question' && $homework->questions->count() > 0)
                            {{-- ===== الاختبار التفاعلي ===== --}}
                            @php
                                $questions = $homework->questions;
                                $totalQ = $questions->count();
                                // مؤقّت: عدد الدقائق = عدد الأسئلة × 2 (افتراضي) أو حتى تاريخ التسليم إن كان قريباً
                                $dueTs = $homework->due_date ? \Carbon\Carbon::parse($homework->due_date)->timestamp : 0;
                            @endphp
                            <div class="card" id="quiz_card">
                                <div class="card-header alert-success d-flex justify-content-between align-items-center flex-wrap" style="font-family:'Cairo',sans-serif">
                                    <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> أسئلة الواجب</h5>
                                    @if($dueTs)
                                        <div id="quiz_timer" class="badge badge-danger p-2" style="font-size:1rem">
                                            <i class="fas fa-stopwatch"></i> <span id="quiz_timer_text">--:--</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="card-body" style="font-family: 'Cairo', sans-serif">
                                    {{-- شريط التقدّم --}}
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span id="quiz_counter" class="text-muted">السؤال 1 من {{ $totalQ }}</span>
                                        <span id="quiz_answered_badge" class="badge badge-info">أُجيبت 0</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 10px;">
                                        <div id="quiz_progress" class="progress-bar bg-success" style="width: 0%"></div>
                                    </div>

                                    <form id="quiz_form" action="{{ route('student.homework.submit', $homework->id) }}" method="post">
                                        @csrf
                                        @foreach($questions as $idx => $q)
                                            @php
                                                $isChoice = in_array($q->question_type, ['mcq_single','true_false'], true);
                                                $opts = $q->options_array;
                                            @endphp
                                            <div class="q-card" data-q="{{ $q->id }}" data-idx="{{ $idx }}" style="display:none">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 style="font-size:1.15rem">
                                                        <span class="badge badge-secondary ml-2">{{ $idx + 1 }}</span>
                                                        {{ $q->title }}
                                                    </h6>
                                                    @if($q->score)
                                                        <span class="badge badge-info">{{ rtrim(rtrim(number_format($q->score,2),'0'),'.') }} درجة</span>
                                                    @endif
                                                </div>

                                                @if($isChoice)
                                                    <div class="q-options mt-2">
                                                        @foreach($opts as $opt)
                                                            <label class="q-option d-flex align-items-center mb-2 p-2 border rounded"
                                                                   style="cursor:pointer; transition:all .15s; font-size:1.05rem">
                                                                <input class="q-radio d-none" type="radio"
                                                                       name="answer_{{ $q->id }}" value="{{ $opt }}">
                                                                <span class="q-bullet ml-2"
                                                                      style="width:20px;height:20px;border:2px solid #adb5bd;border-radius:50%;flex:0 0 20px"></span>
                                                                <span class="q-text">{{ $opt }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <textarea class="q-essay form-control mt-2" rows="4"
                                                              name="answer_{{ $q->id }}"
                                                              placeholder="اكتب إجابتك هنا..."></textarea>
                                                @endif
                                            </div>
                                        @endforeach

                                        {{-- شاشة المراجعة --}}
                                        <div id="quiz_review" style="display:none">
                                            <h5><i class="fas fa-clipboard-check"></i> مراجعة الإجابات قبل التسليم</h5>
                                            <p class="text-muted">تأكّد من إجاباتك. الأسئلة بدون إجابة ستُحتسب صفراً.</p>
                                            <div id="quiz_review_list" class="list-group mb-3"></div>
                                            <div class="d-flex justify-content-between">
                                                <button type="button" class="btn btn-secondary btn-lg" id="quiz_back_from_review">
                                                    <i class="fas fa-arrow-right"></i> عودة للأسئلة
                                                </button>
                                                <button type="submit" class="btn btn-success btn-lg" id="quiz_final_submit">
                                                    <i class="fas fa-paper-plane"></i> تأكيد التسليم النهائي
                                                </button>
                                            </div>
                                        </div>

                                        {{-- أزرار التنقّل --}}
                                        <div id="quiz_nav" class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary btn-lg" id="quiz_prev" disabled>
                                                <i class="fas fa-arrow-right"></i> السابق
                                            </button>
                                            <button type="button" class="btn btn-primary btn-lg" id="quiz_next">
                                                التالي <i class="fas fa-arrow-left"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <script>
                            (function () {
                                var cards = document.querySelectorAll('.q-card');
                                var total = cards.length;
                                var current = 0;
                                var nav = document.getElementById('quiz_nav');
                                var review = document.getElementById('quiz_review');
                                var counterEl = document.getElementById('quiz_counter');
                                var progressEl = document.getElementById('quiz_progress');
                                var answeredEl = document.getElementById('quiz_answered_badge');
                                var prevBtn = document.getElementById('quiz_prev');
                                var nextBtn = document.getElementById('quiz_next');

                                function show(i) {
                                    cards.forEach(function (c, idx) {
                                        c.style.display = (idx === i) ? 'block' : 'none';
                                    });
                                    nav.style.display = 'flex';
                                    review.style.display = 'none';
                                    counterEl.textContent = 'السؤال ' + (i + 1) + ' من ' + total;
                                    progressEl.style.width = Math.round((i + 1) / total * 100) + '%';
                                    prevBtn.disabled = (i === 0);
                                    nextBtn.innerHTML = (i === total - 1)
                                        ? 'مراجعة وتسليم <i class="fas fa-check-double"></i>'
                                        : 'التالي <i class="fas fa-arrow-left"></i>';
                                    current = i;
                                    window.scrollTo({ top: document.getElementById('quiz_card').offsetTop - 20, behavior: 'smooth' });
                                }

                                function answeredCount() {
                                    var n = 0;
                                    cards.forEach(function (c) {
                                        if (c.querySelector('.q-radio:checked')) n++;
                                        var ta = c.querySelector('.q-essay');
                                        if (ta && ta.value.trim() !== '') n++;
                                    });
                                    return n;
                                }
                                function refreshAnswered() {
                                    var n = answeredCount();
                                    answeredEl.textContent = 'أُجيبت ' + n + '/' + total;
                                    answeredEl.className = 'badge ' + (n === total ? 'badge-success' : 'badge-info');
                                }

                                // تمييز الخيار المحدد بصرياً
                                document.querySelectorAll('.q-option').forEach(function (lbl) {
                                    var radio = lbl.querySelector('.q-radio');
                                    var bullet = lbl.querySelector('.q-bullet');
                                    lbl.addEventListener('click', function () { refreshAnswered(); });
                                    // تحديث النمط عند تغيّر التحديد داخل نفس السؤال
                                    radio.addEventListener('change', function () {
                                        lbl.closest('.q-options').querySelectorAll('.q-option').forEach(function (l2) {
                                            var r2 = l2.querySelector('.q-radio');
                                            var b2 = l2.querySelector('.q-bullet');
                                            var on = r2.checked;
                                            l2.style.borderColor = on ? '#28a745' : '#dee2e6';
                                            l2.style.background = on ? '#e7f6ec' : '#fff';
                                            b2.style.borderColor = on ? '#28a745' : '#adb5bd';
                                            b2.style.background = on ? '#28a745' : '#fff';
                                        });
                                        refreshAnswered();
                                    });
                                });
                                // للأسئلة المقالية: تحديث العدّاد عند الكتابة
                                document.querySelectorAll('.q-essay').forEach(function (ta) {
                                    ta.addEventListener('input', refreshAnswered);
                                });

                                nextBtn.addEventListener('click', function () {
                                    if (current < total - 1) { show(current + 1); }
                                    else { openReview(); }
                                });
                                prevBtn.addEventListener('click', function () {
                                    if (current > 0) show(current - 1);
                                });
                                document.getElementById('quiz_back_from_review').addEventListener('click', function () {
                                    show(current);
                                });

                                function openReview() {
                                    cards.forEach(function (c) { c.style.display = 'none'; });
                                    nav.style.display = 'none';
                                    review.style.display = 'block';
                                    progressEl.style.width = '100%';
                                    counterEl.textContent = 'مراجعة نهائية';
                                    var list = document.getElementById('quiz_review_list');
                                    list.innerHTML = '';
                                    cards.forEach(function (c, idx) {
                                        var qid = c.getAttribute('data-q');
                                        var titleEl = c.querySelector('h6');
                                        var titleText = titleEl ? titleEl.textContent.trim() : ('سؤال ' + (idx+1));
                                        var radio = c.querySelector('.q-radio:checked');
                                        var ta = c.querySelector('.q-essay');
                                        var ans = radio ? radio.value : (ta ? ta.value.trim() : '');
                                        var item = document.createElement('a');
                                        item.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                                        item.style.cursor = 'pointer';
                                        item.innerHTML =
                                            '<span><span class="badge badge-secondary ml-2">' + (idx+1) + '</span> ' + titleText + '</span>' +
                                            (ans ? '<span class="text-success"><i class="fas fa-check"></i> ' + ans + '</span>'
                                                 : '<span class="text-danger"><i class="fas fa-exclamation"></i> بدون إجابة</span>');
                                        item.addEventListener('click', function () { show(idx); });
                                        list.appendChild(item);
                                    });
                                    window.scrollTo({ top: review.offsetTop - 20, behavior: 'smooth' });
                                }

                                // تأكيد التسليم
                                document.getElementById('quiz_form').addEventListener('submit', function (e) {
                                    if (!confirm('هل تريد تسليم الواجب نهائياً؟ لن تتمكن من تعديل إجاباتك بعد التسليم.')) {
                                        e.preventDefault();
                                    }
                                });

                                // المؤقّت: عد تنازلي حتى تاريخ التسليم
                                var dueTs = {{ $dueTs ?: 0 }};
                                if (dueTs) {
                                    var timerEl = document.getElementById('quiz_timer_text');
                                    function tick() {
                                        var diff = dueTs - Math.floor(Date.now()/1000);
                                        if (diff <= 0) {
                                            timerEl.textContent = 'انتهى الوقت';
                                            document.getElementById('quiz_timer').className = 'badge badge-dark p-2';
                                            // تسليم آلي عند انتهاء الوقت
                                            if (!document.getElementById('quiz_submitted_flag')) {
                                                var f = document.getElementById('quiz_form');
                                                if (f) { f.submit(); }
                                            }
                                            return;
                                        }
                                        var h = Math.floor(diff/3600), m = Math.floor((diff%3600)/60), s = diff%60;
                                        timerEl.textContent =
                                            (h>0 ? (h+':') : '') +
                                            (m<10 && h>0 ? '0'+m : m) + ':' + (s<10 ? '0'+s : s);
                                        if (diff <= 300) { // آخر 5 دقائق
                                            document.getElementById('quiz_timer').className = 'badge badge-warning p-2';
                                        }
                                        setTimeout(tick, 1000);
                                    }
                                    tick();
                                }

                                show(0);
                                refreshAnswered();
                            })();
                            </script>
                        @else
                            <div class="alert alert-info">لا توجد أسئلة في هذا الواجب بعد.</div>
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
