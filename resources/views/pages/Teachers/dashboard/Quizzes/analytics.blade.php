@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        تحليلات أداء الاختبار
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        تحليلات أداء الاختبار
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-info text-white d-flex justify-content-between flex-wrap">
                    <span><i class="fas fa-chart-bar"></i> تحليلات: {{ $quizz->getTranslation('name', 'ar') }}</span>
                    <a href="{{ route('teacher.quiz.attempts', $quizz->id) }}" class="btn btn-sm btn-light">
                        <i class="fas fa-tv"></i> مراقبة المحاولات
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-30">
                        <div class="col-md-4 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.6rem; font-weight:800; color:#6366f1">{{ $attempts->count() }}</div>
                                    <div class="text-muted">عدد المحاولات المكتملة</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-6">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.6rem; font-weight:800; color:#10b981">{{ $avgScore !== null ? round($avgScore, 1) : '—' }}</div>
                                    <div class="text-muted">متوسط الدرجة (من {{ $maxScore }})</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-12">
                            <div class="card card-statistics" style="border:1px solid #e2e8f0; border-radius:12px">
                                <div class="card-body text-center py-3">
                                    <div style="font-size:1.6rem; font-weight:800; color:#f59e0b">
                                        {{ $avgScore !== null && $maxScore > 0 ? round(($avgScore / $maxScore) * 100) . '%' : '—' }}
                                    </div>
                                    <div class="text-muted">متوسط النسبة العامة</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3"><i class="fas fa-question-circle"></i> تحليل الأسئلة (الأصعب يظهر أولاً)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>السؤال</th>
                                <th>ضمن المحاولات</th>
                                <th>صحيح</th>
                                <th>خطأ</th>
                                <th>متروك</th>
                                <th>نسبة النجاح</th>
                                <th>متوسط الوقت</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse(collect($rows)->sortByDesc(fn ($r) => $r['success'] === null ? 101 : $r['success'])->values() as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="text-right">{{ \Illuminate\Support\Str::limit($row['question']->title, 80) }}</td>
                                    <td>{{ $row['included'] }}</td>
                                    <td><span class="badge badge-success">{{ $row['right'] }}</span></td>
                                    <td><span class="badge badge-danger">{{ $row['wrong'] }}</span></td>
                                    <td><span class="badge badge-secondary">{{ $row['skipped'] }}</span></td>
                                    <td>
                                        @if($row['success'] !== null)
                                            <span class="badge {{ $row['success'] >= 60 ? 'badge-success' : ($row['success'] >= 40 ? 'badge-warning' : 'badge-danger') }}">
                                                {{ $row['success'] }}%
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $row['avgTime'] !== null ? $row['avgTime'] . ' ث' : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-muted">لا توجد محاولات مكتملة لتحليلها بعد</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted" style="font-size:.8rem">
                        <i class="fas fa-info-circle"></i>
                        متوسط الوقت يُحسب من الحفظ التلقائي للطالب (الوقت الفعلي الذي قضاه أمام كل سؤال)،
                        ولا يظهر إلا للمحاولات التي أدّيت سؤالاً-بسؤال. «ضمن المحاولات» أقل من العدد الكلي
                        عندما يكون السحب العشوائي مفعلاً.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
