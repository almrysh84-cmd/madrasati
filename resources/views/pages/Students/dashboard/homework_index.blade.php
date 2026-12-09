@extends('layouts.master')

@section('css')
    @toastr_css
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
    @section('title')
        واجباتي
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        واجباتي الدراسية
    @stop
@endsection

@section('content')
<div class="student-scope" style="font-family:'Cairo',sans-serif">
    <div class="stu-card">
        <h4 class="stu-section-title"><i class="fas fa-tasks"></i> واجباتي ({{ $counts['all'] }})</h4>

        @if(session()->has('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- ===== فلتر الحالة ===== --}}
        <div class="stu-filter-tabs">
            <a href="{{ url('/en/my_homework?status=all') }}" class="stu-filter-tab {{ $statusFilter==='all'?'active':'' }}">
                الكل ({{ $counts['all'] }})
            </a>
            <a href="{{ url('/en/my_homework?status=new') }}" class="stu-filter-tab {{ $statusFilter==='new'?'active':'' }}">
                <i class="fas fa-circle" style="color:#17a2b8"></i> جديدة ({{ $counts['new'] }})
            </a>
            <a href="{{ url('/en/my_homework?status=inprogress') }}" class="stu-filter-tab {{ $statusFilter==='inprogress'?'active':'' }}">
                <i class="fas fa-clock" style="color:#3b5bdb"></i> تم التسليم ({{ $counts['inprogress'] }})
            </a>
            <a href="{{ url('/en/my_homework?status=submitted') }}" class="stu-filter-tab {{ $statusFilter==='submitted'?'active':'' }}">
                <i class="fas fa-check-circle" style="color:#28a745"></i> تم التقييم ({{ $counts['submitted'] }})
            </a>
            <a href="{{ url('/en/my_homework?status=returned') }}" class="stu-filter-tab {{ $statusFilter==='returned'?'active':'' }}">
                <i class="fas fa-undo" style="color:#ffc107"></i> للمراجعة ({{ $counts['returned'] }})
            </a>
            <a href="{{ url('/en/my_homework?status=late') }}" class="stu-filter-tab {{ $statusFilter==='late'?'active':'' }}">
                <i class="fas fa-exclamation-circle" style="color:#dc3545"></i> متأخرة ({{ $counts['late'] }})
            </a>
        </div>

        @if($homeworks->isEmpty())
            <div class="stu-empty">
                <i class="fas fa-clipboard-list" style="font-size:2rem;color:#adb5bd"></i>
                <h5>لا توجد واجبات في هذه الحالة</h5>
                <p>جرّب فلتراً آخر، أو انتظر أن يخصّص معلمك واجباً جديداً.</p>
                <a href="{{ url('/en/my_homework?status=all') }}" class="stu-btn stu-btn-link">عرض كل الواجبات</a>
            </div>
        @else
            <div class="stu-hw-cards">
                @foreach($homeworks as $hw)
                    @php
                        $typeMap = ['file'=>'ملف','image'=>'صورة','question'=>'أسئلة تفاعلية'];
                        $stMap = [
                            'new'         => ['label'=>'جديد','cls'=>'','badge'=>'info'],
                            'submitted'   => ['label'=>'تم التسليم','cls'=>'stu-hw-done','badge'=>'info'],
                            'graded'      => ['label'=>'تم التقييم','cls'=>'stu-hw-done','badge'=>'success'],
                            'needs_review'=> ['label'=>'للمراجعة','cls'=>'stu-hw-review','badge'=>'warning'],
                            'late'        => ['label'=>'متأخّر','cls'=>'stu-hw-late','badge'=>'danger'],
                        ][$hw->student_status] ?? ['label'=>$hw->student_status,'cls'=>'','badge'=>'secondary'];
                        $overdue = $hw->due_date && \Carbon\Carbon::parse($hw->due_date)->lt(now()) && $hw->student_status==='new';
                        $btnLabel = in_array($hw->student_status, ['submitted','graded','needs_review']) ? 'أكمل / راجع' : 'ابدأ';
                    @endphp
                    <div class="stu-hw-card {{ $stMap['cls'] }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <h6 class="mb-1">{{ $hw->getTranslation('title','ar') }}</h6>
                            <span class="stu-badge {{ $stMap['badge'] }}">{{ $stMap['label'] }}</span>
                        </div>
                        <div class="text-muted" style="font-size:.85rem; margin-bottom:6px">
                            <i class="fas fa-book"></i> {{ $hw->subject ? $hw->subject->getTranslation('name','ar') : '—' }}
                            · <i class="fas fa-chalkboard-teacher"></i> {{ $hw->teacher ? $hw->teacher->getTranslation('name','ar') : '—' }}
                            · <span class="stu-badge {{ $overdue?'danger':'info' }}">{{ $typeMap[$hw->type] ?? $hw->type }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div style="font-size:.85rem">
                                @if($hw->due_date)
                                    <i class="fas fa-clock" style="color:{{ $overdue?'#dc3545':'#28a745' }}"></i>
                                    {{ $hw->due_date }}
                                @else
                                    <span class="text-muted">بدون موعد</span>
                                @endif
                                @if($hw->score)
                                    · <i class="fas fa-star" style="color:#ffc107"></i> {{ $hw->score }}
                                @endif
                            </div>
                            <div style="display:flex; gap:6px">
                                <a href="{{ url('/en/my_homework/'.$hw->id) }}" class="stu-btn stu-btn-primary" style="padding:6px 14px">
                                    {{ $btnLabel }} <i class="fas fa-arrow-left"></i>
                                </a>
                                @if(in_array($hw->type,['file','image']) && $hw->file_name)
                                    <a href="{{ url('/en/student_homework_download/'.$hw->file_name) }}" target="_blank" class="stu-btn stu-btn-success" style="padding:6px 10px" title="تنزيل ملف الواجب">
                                        <i class="fas fa-download"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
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
