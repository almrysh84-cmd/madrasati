@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        مراقبة محاولات الاختبار
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        مراقبة محاولات الاختبار
    @stop
@endsection
@section('content')
    @php
        $maxScore = (float) $quizz->questions->sum('score');
        $deadlineOf = function ($attempt) use ($quizz) {
            if ($quizz->timer_type !== 'total' || !$quizz->duration_minutes || !$attempt->started_at) {
                return null;
            }
            return $attempt->started_at->timestamp + ((int) $quizz->duration_minutes * 60) + (int) $attempt->extended_seconds;
        };
    @endphp
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center flex-wrap">
                    <span><i class="fas fa-tv"></i> مراقبة محاولات: {{ $quizz->getTranslation('name', 'ar') }}</span>
                    <div>
                        <a href="{{ route('teacher.quiz.analytics', $quizz->id) }}" class="btn btn-sm btn-light ml-1">
                            <i class="fas fa-chart-bar"></i> التحليلات
                        </a>
                        <a href="{{ route('teacher.quiz.export', $quizz->id) }}" class="btn btn-sm btn-light">
                            <i class="fas fa-file-csv"></i> تصدير Excel/CSV
                        </a>
                    </div>
                </div>
                <div class="card-body">

                    {{-- المحاولات الجارية الآن --}}
                    <h5 class="mt-2 mb-3" style="color:#6366f1"><i class="fas fa-running"></i> المحاولات الجارية ({{ $running->count() }})</h5>
                    <div class="table-responsive mb-30">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>الطالب</th>
                                <th>التقدم</th>
                                <th>الوقت المتبقي</th>
                                <th>مرات الخروج</th>
                                <th>آخر ظهور</th>
                                <th>الإجراءات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($running as $attempt)
                                @php
                                    $deadline = $deadlineOf($attempt);
                                    $remaining = $deadline ? max(0, $deadline - now()->timestamp) : null;
                                    $answered = isset($attempt->progress_json['answers'])
                                        ? collect($attempt->progress_json['answers'])->filter(fn ($v) => is_string($v) && trim($v) !== '')->count() : 0;
                                    $seen = $attempt->last_seen_at ? $attempt->last_seen_at->diffForHumans() : '—';
                                @endphp
                                <tr @if($attempt->exit_count >= ($quizz->auto_submit_exits ?: 9999)) style="background:#fee2e2" @endif>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $attempt->student ? $attempt->student->name : '—' }}</td>
                                    <td><span class="badge badge-info">{{ $answered }} / {{ count($attempt->question_order ?: []) }}</span> سؤال</td>
                                    <td>
                                        @if($remaining !== null)
                                            <span class="badge {{ $remaining < 300 ? 'badge-danger' : 'badge-success' }}">
                                                {{ floor($remaining / 60) }}:{{ str_pad($remaining % 60, 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                        @elseif($attempt->started_at)
                                            {{ $attempt->started_at->diffInMinutes(now()) }} دقيقة مضت
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        @if($attempt->exit_count > 0)
                                            <span class="badge badge-danger">{{ $attempt->exit_count }}</span>
                                        @else
                                            <span class="badge badge-success">0</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $seen }}</small></td>
                                    <td>
                                        <a href="{{ route('teacher.quiz.attempt.show', $attempt->id) }}"
                                           class="btn btn-secondary btn-sm" title="سجل التدقيق"><i class="fas fa-search"></i></a>
                                        <form action="{{ route('teacher.quiz.attempt.extend', $attempt->id) }}" method="post"
                                              class="d-inline" style="display:inline-flex; gap:4px">
                                            @csrf
                                            <select name="minutes" class="form-control form-control-sm" style="width:70px">
                                                <option value="5">+5د</option>
                                                <option value="10">+10د</option>
                                                <option value="15">+15د</option>
                                                <option value="30">+30د</option>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm" title="تمديد الوقت"><i class="fas fa-plus-circle"></i></button>
                                        </form>
                                        <form action="{{ route('teacher.quiz.attempt.terminate', $attempt->id) }}" method="post" class="d-inline"
                                              onsubmit="return confirm('إنهاء محاولة الطالب فوراً؟ ستُصحَّح من الإجابات المحفوظة.')">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm" title="إنهاء المحاولة"><i class="fas fa-stop-circle"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-muted">لا توجد محاولات جارية الآن</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- المحاولات المكتملة --}}
                    <h5 class="mb-3" style="color:#059669"><i class="fas fa-check-double"></i> المحاولات المكتملة ({{ $finished->count() }})</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>الطالب</th>
                                <th>المحاولة</th>
                                <th>الدرجة</th>
                                <th>النسبة</th>
                                <th>مرات الخروج</th>
                                <th>المدة</th>
                                <th>التاريخ</th>
                                <th>سجل التدقيق</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($finished as $attempt)
                                @php
                                    $duration = $attempt->started_at && $attempt->submitted_at
                                        ? round($attempt->started_at->diffInMinutes($attempt->submitted_at, true), 1) : null;
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $attempt->student ? $attempt->student->name : '—' }}</td>
                                    <td>{{ $attempt->attempt_number }}</td>
                                    <td><strong>{{ $attempt->score }}</strong> / {{ $maxScore }}</td>
                                    <td>
                                        @if($maxScore > 0)
                                            @php $pct = round(($attempt->score / $maxScore) * 100); @endphp
                                            <span class="badge {{ $pct >= 50 ? 'badge-success' : 'badge-danger' }}">{{ $pct }}%</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $attempt->exit_count > 0 ? '<span class="badge badge-danger">'.$attempt->exit_count.'</span>' : '0' }}</td>
                                    <td>{{ $duration !== null ? $duration.' د' : '—' }}</td>
                                    <td><small>{{ optional($attempt->submitted_at)->format('Y-m-d H:i') }}</small></td>
                                    <td>
                                        <a href="{{ route('teacher.quiz.attempt.show', $attempt->id) }}"
                                           class="btn btn-secondary btn-sm"><i class="fas fa-search"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-muted">لا توجد محاولات مكتملة بعد</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
