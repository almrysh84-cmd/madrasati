@extends('layouts.master')

@section('css')
    @toastr_css
    <link href="{{ URL::asset('assets/css/student-ui.css') }}" rel="stylesheet">
    @section('title')
        {{ $subject->getTranslation('name', 'ar') }}
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        {{ $subject->getTranslation('name', 'ar') }}
    @stop
@endsection

@section('content')
<div class="student-scope" style="font-family:'Cairo',sans-serif">
    <div class="row">
        <div class="col-md-12 mb-30">
            {{-- ===== معلومات المادة والمعلم ===== --}}
            <div class="card shadow-sm mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <a href="{{ url('/en/student_subjects') }}" class="btn btn-sm btn-light ml-2">
                        <i class="fas fa-arrow-right"></i> رجوع للمواد
                    </a>
                    <span><i class="fas fa-book"></i> {{ $subject->getTranslation('name', 'ar') }}</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-primary"><i class="fas fa-info-circle"></i> معلومات المادة</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-muted"><i class="fas fa-book text-primary"></i> اسم المادة:</td>
                                    <td><strong>{{ $subject->getTranslation('name', 'ar') }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted"><i class="fas fa-graduation-cap text-primary"></i> المرحلة:</td>
                                    <td><strong>{{ $subject->grade ? $subject->grade->getTranslation('Name', 'ar') : '-' }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted"><i class="fas fa-chalkboard text-primary"></i> الصف:</td>
                                    <td><strong>{{ $subject->classroom ? $subject->classroom->getTranslation('Name_Class', 'ar') : '-' }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted"><i class="fas fa-layer-group text-primary"></i> الفصل الدراسي:</td>
                                    <td><strong>{{ $subject->term == 2 ? 'الفصل الثاني' : 'الفصل الأول' }}</strong></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-info"><i class="fas fa-chalkboard-teacher"></i> معلم المادة</h5>
                            @if($subject->teacher)
                                <div class="card border-info">
                                    <div class="card-body text-center">
                                        <img src="{{ URL::asset('assets/images/teacher.png') }}" class="rounded-circle mb-2" style="width:80px;height:80px">
                                        <h5><strong>{{ $subject->teacher->getTranslation('name', 'ar') }}</strong></h5>
                                        <p class="text-muted mb-2">{{ $subject->teacher->email }}</p>
                                        <a href="{{ url('/en/student_subjects/' . $subject->id . '/messages') }}" class="btn btn-info btn-sm w-100">
                                            <i class="fas fa-comments"></i> مراسلة المعلم
                                        </a>
                                    </div>
                                </div>
                            @else
                                <p class="text-muted">لا يوجد معلم مرتبط بهذه المادة حالياً.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== الإحصائيات السريعة ===== --}}
            <div class="row mb-3">
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-info text-center"><div class="card-body">
                        <i class="fas fa-tasks text-info fa-2x"></i>
                        <h3 class="mt-2 mb-0 text-info">{{ $homeworks->count() }}</h3>
                        <small class="text-muted">واجبات</small>
                    </div></div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-warning text-center"><div class="card-body">
                        <i class="fas fa-file-alt text-warning fa-2x"></i>
                        <h3 class="mt-2 mb-0 text-warning">{{ $quizzes->count() }}</h3>
                        <small class="text-muted">اختبارات</small>
                    </div></div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-primary text-center"><div class="card-body">
                        <i class="fas fa-video text-primary fa-2x"></i>
                        <h3 class="mt-2 mb-0 text-primary">{{ $lessons->count() }}</h3>
                        <small class="text-muted">دروس/حصص</small>
                    </div></div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-success text-center"><div class="card-body">
                        <i class="fas fa-folder text-success fa-2x"></i>
                        <h3 class="mt-2 mb-0 text-success">{{ $files->count() }}</h3>
                        <small class="text-muted">ملفات</small>
                    </div></div>
                </div>
            </div>

            {{-- ===== التبويبات ===== --}}
            <div class="stu-tabs">
                <button class="stu-tab active" data-tab="lessons"><i class="fas fa-video"></i> الدروس</button>
                <button class="stu-tab" data-tab="homeworks"><i class="fas fa-tasks"></i> الواجبات</button>
                <button class="stu-tab" data-tab="exams"><i class="fas fa-file-alt"></i> الاختبارات والدرجات</button>
                <button class="stu-tab" data-tab="files"><i class="fas fa-folder"></i> الملفات</button>
                <button class="stu-tab" data-tab="attendance"><i class="fas fa-calendar-check"></i> الحضور</button>
            </div>

            {{-- ===== الدروس / الحصص الإلكترونية ===== --}}
            <div class="stu-tab-pane active" id="tab-lessons">
                <div class="card shadow-sm">
                    <div class="card-body">
                        @if($lessons->isEmpty())
                            <p class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> لا توجد دروس/حصص مسجّلة لصفك حالياً.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered table-sm">
                                    <thead><tr class="alert-primary">
                                        <th>#</th><th>الموضوع</th><th>المعلم</th><th>الوقت</th><th>المدة</th><th>الانضمام</th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($lessons as $l)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $l->topic }}</td>
                                                <td>{{ $l->created_by }}</td>
                                                <td>{{ \Carbon\Carbon::parse($l->start_at)->format('Y/m/d - h:i A') }}</td>
                                                <td>{{ $l->duration }} دقيقة</td>
                                                <td>
                                                    @if($l->join_url)
                                                        <a href="{{ $l->join_url }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                                                            <i class="fas fa-video"></i> انضمام
                                                        </a>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== الواجبات ===== --}}
            <div class="stu-tab-pane" id="tab-homeworks">
                <div class="card shadow-sm">
                    <div class="card-body">
                        @if($homeworks->isEmpty())
                            <p class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> لا توجد واجبات في هذه المادة حالياً.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered table-sm">
                                    <thead><tr class="alert-info">
                                        <th>#</th><th>عنوان الواجب</th><th>تاريخ التسليم</th><th>الدرجة</th><th>العمليات</th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($homeworks as $hw)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $hw->getTranslation('title', 'ar') }}</td>
                                                <td>
                                                    @if($hw->due_date)
                                                        <span style="color: {{ \Carbon\Carbon::parse($hw->due_date)->lt(now()) ? '#dc3545' : '#28a745' }}">{{ $hw->due_date }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td><span class="badge badge-warning">{{ $hw->score ?: '—' }}</span></td>
                                                <td>
                                                    <a href="{{ url('/en/my_homework/' . $hw->id) }}" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-eye"></i> فتح
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== الاختبارات والدرجات ===== --}}
            <div class="stu-tab-pane" id="tab-exams">
                <div class="card shadow-sm">
                    <div class="card-body">
                        @if($quizzes->isEmpty())
                            <p class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> لا توجد اختبارات في هذه المادة حالياً.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered table-sm">
                                    <thead><tr class="alert-warning">
                                        <th>#</th><th>الاختبار</th><th>درجتي</th><th>الحالة</th><th>العمليات</th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($quizzes as $quiz)
                                            @php $myDegree = $degrees->firstWhere('quizze_id', $quiz->id); @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $quiz->getTranslation('name', 'ar') }}</td>
                                                <td>
                                                    @if($myDegree)
                                                        <span class="badge badge-success">{{ $myDegree->score }}</span>
                                                    @else
                                                        <span class="badge badge-secondary">لم يُخض</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($myDegree)
                                                        @if($myDegree->abuse == '1')
                                                            <span class="badge badge-danger">ملغي (تلاعب)</span>
                                                        @else
                                                            <span class="badge badge-success">مُكتمل</span>
                                                        @endif
                                                    @else
                                                        <span class="badge badge-info">متاح</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if(!$myDegree)
                                                        <a href="{{ route('student.take_quiz', $quiz->id) }}" class="btn btn-success btn-sm">
                                                            <i class="fas fa-pen"></i> أداء
                                                        </a>
                                                    @else
                                                        <span class="text-muted"><i class="fas fa-check"></i> أُدِّي</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== الملفات ===== --}}
            <div class="stu-tab-pane" id="tab-files">
                <div class="card shadow-sm">
                    <div class="card-body">
                        @if($files->isEmpty())
                            <p class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> لا توجد ملفات لصفك حالياً.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered table-sm">
                                    <thead><tr class="alert-success">
                                        <th>#</th><th>اسم الملف</th><th>المعلم</th><th>تنزيل</th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($files as $f)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $f->title }}</td>
                                                <td>{{ $f->teacher ? $f->teacher->getTranslation('name','ar') : '—' }}</td>
                                                <td>
                                                    <a href="{{ route('student.library.download', $f->file_name) }}" class="btn btn-success btn-sm" target="_blank">
                                                        <i class="fas fa-download"></i> تنزيل
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== الحضور ===== --}}
            <div class="stu-tab-pane" id="tab-attendance">
                <div class="card shadow-sm">
                    <div class="card-body">
                        @if($attendanceRecords->isEmpty())
                            <p class="text-muted text-center py-3"><i class="fas fa-info-circle"></i> لا يوجد سجل حضور في هذه المادة.</p>
                        @else
                            <div class="row mb-3">
                                <div class="col-md-6"><div class="alert alert-success"><i class="fas fa-check-circle"></i> أيام الحضور: <strong>{{ $presentCount }}</strong></div></div>
                                <div class="col-md-6"><div class="alert alert-danger"><i class="fas fa-times-circle"></i> أيام الغياب: <strong>{{ $absentCount }}</strong></div></div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered table-sm">
                                    <thead><tr class="alert-success"><th>#</th><th>التاريخ</th><th>الحالة</th></tr></thead>
                                    <tbody>
                                        @foreach($attendanceRecords as $att)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $att->attendence_date }}</td>
                                                <td>
                                                    @if($att->attendence_status)
                                                        <span class="badge badge-success">حاضر</span>
                                                    @else
                                                        <span class="badge badge-danger">غائب</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.querySelectorAll('.stu-tab').forEach(function(btn){
    btn.addEventListener('click', function(){
        document.querySelectorAll('.stu-tab').forEach(function(b){ b.classList.remove('active'); });
        document.querySelectorAll('.stu-tab-pane').forEach(function(p){ p.classList.remove('active'); });
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});
</script>
@endsection

@section('js')
    @toastr_js
    @toastr_render
@endsection
