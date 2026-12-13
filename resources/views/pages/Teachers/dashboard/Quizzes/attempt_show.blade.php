@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        تفاصيل المحاولة وسجل التدقيق
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        تفاصيل المحاولة وسجل التدقيق
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-secondary text-white d-flex justify-content-between flex-wrap">
                    <span><i class="fas fa-user-shield"></i> محاولة #{{ $attempt->id }} — {{ $attempt->student ? $attempt->student->name : '—' }}</span>
                    <a href="{{ route('teacher.quiz.attempts', $attempt->quizze_id) }}" class="btn btn-sm btn-light">
                        <i class="fas fa-arrow-right"></i> رجوع للمراقبة
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-30">
                        <div class="col-md-3 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.5rem; font-weight:800; color:#1e293b">{{ $attempt->status === 'in_progress' ? 'جارية' : ($attempt->status === 'terminated' ? 'أنهىها المعلم' : 'مكتملة') }}</div>
                                    <div class="text-muted">الحالة</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.5rem; font-weight:800; color:{{ $attempt->exit_count > 0 ? '#ef4444' : '#10b981' }}">{{ $attempt->exit_count }}</div>
                                    <div class="text-muted">مرات الخروج من الشاشة</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.5rem; font-weight:800; color:#6366f1">{{ $attempt->score ?? '—' }}</div>
                                    <div class="text-muted">الدرجة</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.05rem; font-weight:800; color:#1e293b">{{ optional($attempt->started_at)->format('Y-m-d H:i') }}</div>
                                    <div class="text-muted">بداية المحاولة {{ $attempt->attempt_number }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3" style="color:#ef4444"><i class="fas fa-shield-alt"></i> سجل التدقيق ({{ count($attempt->audit_log ?: []) }} حدث)</h5>
                    <div class="table-responsive mb-30">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>الحدث</th>
                                <th>التفاصيل</th>
                                <th>الوقت</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse(array_reverse($attempt->audit_log ?: []) as $event)
                                @php
                                    $labels = [
                                        'exit' => ['مغادرة الشاشة/التبويب', 'danger'],
                                        'return' => ['عودة إلى الاختبار', 'secondary'],
                                        'auto_submitted' => ['تسليم تلقائي', 'warning'],
                                        'extended' => ['تمديد وقت من المعلم', 'primary'],
                                        'terminated_by_teacher' => ['إنهاء إداري', 'danger'],
                                        'camera_consent' => ['موافقة الكاميرا', 'info'],
                                    ];
                                    $l = $labels[$event['t']] ?? [$event['t'], 'secondary'];
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><span class="badge badge-{{ $l[1] }}">{{ $l[0] }}</span></td>
                                    <td><small>{{ json_encode($event['m'] ?? [], JSON_UNESCAPED_UNICODE) }}</small></td>
                                    <td><small>{{ $event['at'] }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">لا أحداث مسجلة — محاولة نظيفة</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h5 class="mb-3" style="color:#6366f1"><i class="fas fa-save"></i> آخر إجابات محفوظة تلقائياً</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>السؤال</th>
                                <th>الإجابة المحفوظة</th>
                                <th>الوقت المستغرق</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($attempt->question_order ?: [] as $i => $qid)
                                @php
                                    $q = \App\Models\Question::find($qid);
                                    $ans = $attempt->progress_json['answers'][$qid] ?? '';
                                    $t = $attempt->progress_json['times'][$qid] ?? null;
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td class="text-right">{{ $q ? \Illuminate\Support\Str::limit($q->title, 90) : 'سؤال محذوف #' . $qid }}</td>
                                    <td>{{ $ans !== '' ? $ans : '—' }}</td>
                                    <td>{{ $t ? $t . ' ث' : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">لا إجابات محفوظة</td></tr>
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
