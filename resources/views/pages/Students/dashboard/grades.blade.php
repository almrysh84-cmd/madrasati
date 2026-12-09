@extends('layouts.master')

@section('css')
    @toastr_css
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
    @section('title')
        درجاتي
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        درجاتي
    @stop
@endsection

@section('content')
<div class="student-scope" style="font-family:'Cairo',sans-serif">
    <div class="stu-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
            <h4 class="stu-section-title mb-0"><i class="fas fa-award"></i> درجاتي</h4>
            <form method="get" class="d-flex align-items-center" style="gap:8px">
                <select name="subject" class="custom-select custom-select-sm" onchange="this.form.submit()" style="min-width:180px">
                    <option value="0">كل المواد</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}" {{ (int)$subjectFilter === (int)$s->id ? 'selected' : '' }}>
                            {{ $s->getTranslation('name','ar') }}
                        </option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm btn-primary">تصفية</button></noscript>
            </form>
        </div>

        {{-- ملخص --}}
        <div class="stu-stats">
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-success"><i class="fas fa-percentage"></i></div>
                <div><div class="stu-stat-value">{{ number_format($avg,1) }}</div><div class="stu-stat-label">معدّل درجاتي</div></div>
            </div>
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-info"><i class="fas fa-list"></i></div>
                <div><div class="stu-stat-value">{{ $rows->count() }}</div><div class="stu-stat-label">عمليات تقييم</div></div>
            </div>
            <div class="stu-stat-card">
                <div class="stu-stat-icon stu-ic-warning"><i class="fas fa-clock"></i></div>
                <div><div class="stu-stat-value">{{ $rows->where('status','needs_review')->count() }}</div><div class="stu-stat-label">بانتظار المراجعة</div></div>
            </div>
        </div>

        <p class="text-muted" style="font-size:smaller">
            <i class="fas fa-info-circle"></i> تظهر هنا درجات اختباراتك وتسليمات واجباتك مع ملاحظات المعلم.
            الدرجة «منشورة» معتمدة؛ و«أُعيدت للمراجعة» لم تُعتمد بعد. لا تُعرض درجات زملائك.
        </p>

        @if($rows->isEmpty())
            <div class="stu-empty">
                <i class="fas fa-folder-open"></i>
                <h5>لا توجد درجات بعد</h5>
                <p>عند أداء اختبار أو تسليم واجب يُقيّمه المعلم ستظهر درجتك هنا.</p>
                <a href="{{ route('student.subjects.index') }}" class="stu-btn stu-btn-primary">تصفّح موادي</a>
            </div>
        @else
            {{-- بطاقات للموبايل --}}
            <div class="stu-grades-list">
                @foreach($rows as $r)
                    @php
                        $scoreVal = $r->score !== null ? (float)$r->score : null;
                        $maxVal = $r->max !== null ? (float)$r->max : null;
                        $statusClass = [
                            'published' => 'success','graded' => 'success',
                            'needs_review' => 'warning','submitted' => 'info','cancelled' => 'danger',
                        ][$r->status] ?? 'secondary';
                    @endphp
                    <div class="stu-grade-card stu-gc-{{ $statusClass }}">
                        <div class="stu-gc-head">
                            <span class="stu-badge {{ $r->kind === 'exam' ? 'info' : 'warning' }}">
                                <i class="fas {{ $r->kind === 'exam' ? 'fa-pen-alt' : 'fa-tasks' }}"></i>
                                {{ $r->kind === 'exam' ? 'اختبار' : 'واجب' }}
                            </span>
                            <span class="stu-badge {{ $statusClass }}">{{ $r->status_label }}</span>
                        </div>
                        <div class="stu-gc-title">{{ $r->title }}</div>
                        <div class="stu-gc-subject">
                            <i class="fas fa-book"></i> {{ $r->subject }}
                            @if($r->subject_id)
                                · <a href="{{ url('/en/student_subjects/'.$r->subject_id) }}" class="text-info">افتح المادة</a>
                            @endif
                        </div>
                        <div class="stu-gc-foot">
                            <div class="stu-gc-score">
                                @if($scoreVal !== null)
                                    <strong>{{ rtrim(rtrim(number_format($scoreVal,2),'0'),'.') }}</strong>
                                    @if($maxVal) <span class="text-muted">/ {{ rtrim(rtrim(number_format($maxVal,2),'0'),'.') }}</span> @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                            <div class="stu-gc-date text-muted">
                                <i class="fas fa-calendar-day"></i>
                                {{ $r->date ? \Carbon\Carbon::parse($r->date)->format('Y/m/d') : '—' }}
                            </div>
                        </div>
                        @if($r->feedback)
                            <div class="stu-gc-feedback">
                                <i class="fas fa-comment-dots"></i> ملاحظة المعلم: {{ $r->feedback }}
                            </div>
                        @endif
                        @if($r->url)
                            <a href="{{ $r->url }}" class="stu-btn stu-btn-link">عرض التفاصيل <i class="fas fa-arrow-left"></i></a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@section('js')
    @toastr_js
    @toastr_render
@endsection
