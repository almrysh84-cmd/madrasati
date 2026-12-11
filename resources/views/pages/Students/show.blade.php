@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    {{trans('Students_trans.Student_details')}}
@stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
@section('PageTitle')
    {{trans('Students_trans.Student_details')}}
@stop
<!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">
                    <div class="card-body">
                        <a href="{{route('pdf.finalResults', $Student->id)}}" target="_blank" class="btn btn-success btn-sm mb-3" role="button"><i class="fas fa-print"></i> طباعة النتائج النهائية</a>
                        <div class="tab nav-border">
                            <ul class="nav nav-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active show" id="home-02-tab" data-toggle="tab" href="#home-02"
                                       role="tab" aria-controls="home-02"
                                       aria-selected="true">{{trans('Students_trans.Student_details')}}</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="profile-02-tab" data-toggle="tab" href="#profile-02"
                                       role="tab" aria-controls="profile-02"
                                       aria-selected="false">{{trans('Students_trans.Attachments')}}</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="academic-tab" data-toggle="tab" href="#academic-record"
                                       role="tab" aria-controls="academic-record" aria-selected="false">
                                        <i class="fas fa-history"></i> السجل الأكاديمي
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="att-tab" data-toggle="tab" href="#attendance-summary"
                                       role="tab" aria-controls="attendance-summary" aria-selected="false">
                                        <i class="fas fa-clipboard-check"></i> الحضور
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="grades-tab" data-toggle="tab" href="#grades-summary"
                                       role="tab" aria-controls="grades-summary" aria-selected="false">
                                        <i class="fas fa-award"></i> الدرجات
                                    </a>
                                </li>
                            </ul>
                            <div class="tab-content">
                                <div class="tab-pane fade active show" id="home-02" role="tabpanel"
                                     aria-labelledby="home-02-tab">
                                    <table class="table table-striped table-hover" style="text-align:center">
                                        <tbody>
                                        <tr>
                                            <th scope="row">{{trans('Students_trans.name')}}</th>
                                            <td>{{ $Student->name }}</td>
                                            <th scope="row">{{trans('Students_trans.email')}}</th>
                                            <td>{{$Student->email}}</td>
                                            <th scope="row">{{trans('Students_trans.gender')}}</th>
                                            <td>{{$Student->gender->Name}}</td>
                                            <th scope="row">{{trans('Students_trans.Nationality')}}</th>
                                            <td>{{$Student->Nationality->Name}}</td>
                                        </tr>

                                        <tr>
                                            <th scope="row">{{trans('Students_trans.Grade')}}</th>
                                            <td>{{ $Student->grade->Name }}</td>
                                            <th scope="row">{{trans('Students_trans.classrooms')}}</th>
                                            <td>{{$Student->classroom->Name_Class}}</td>
                                            <th scope="row">{{trans('Students_trans.section')}}</th>
                                            <td>{{$Student->section->Name_Section}}</td>
                                            <th scope="row">{{trans('Students_trans.Date_of_Birth')}}</th>
                                            <td>{{ $Student->Date_Birth}}</td>
                                        </tr>

                                        <tr>
                                            <th scope="row">{{trans('Students_trans.parent')}}</th>
                                            <td>{{ $Student->myparent->Name_Father}}</td>
                                            <th scope="row">{{trans('Students_trans.academic_year')}}</th>
                                            <td>{{ $Student->academic_year }}</td>
                                            <th scope="row"></th>
                                            <td></td>
                                            <th scope="row"></th>
                                            <td></td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="tab-pane fade" id="profile-02" role="tabpanel"
                                     aria-labelledby="profile-02-tab">
                                    <div class="card card-statistics">
                                        <div class="card-body">
                                            <form method="post" action="{{route('Upload_attachment')}}" enctype="multipart/form-data">
                                                {{ csrf_field() }}
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label
                                                            for="academic_year">{{trans('Students_trans.Attachments')}}
                                                            : <span class="text-danger">*</span></label>
                                                        <input type="file" accept="image/*" name="photos[]" multiple required>
                                                        <input type="hidden" name="student_name" value="{{$Student->name}}">
                                                        <input type="hidden" name="student_id" value="{{$Student->id}}">
                                                    </div>
                                                </div>
                                                <br><br>
                                                <button type="submit" class="button button-border x-small">
                                                       {{trans('Students_trans.submit')}}
                                                </button>
                                            </form>
                                        </div>
                                        <br>
                                        <table class="table center-aligned-table mb-0 table table-hover"
                                               style="text-align:center">
                                            <thead>
                                            <tr class="table-secondary">
                                                <th scope="col">#</th>
                                                <th scope="col">{{trans('Students_trans.filename')}}</th>
                                                <th scope="col">{{trans('Students_trans.created_at')}}</th>
                                                <th scope="col">{{trans('Students_trans.Processes')}}</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($Student->images as $attachment)
                                                <tr style="text-align:center;vertical-align:middle">
                                                    <td>{{$loop->iteration}}</td>
                                                    <td>{{$attachment->filename}}</td>
                                                    <td>{{$attachment->created_at->diffForHumans()}}</td>
                                                    <td colspan="2">
                                                        <a class="btn btn-outline-info btn-sm"
                                                           href="{{url('Download_attachment')}}/{{ $attachment->imageable->id }}/{{$attachment->filename}}"
                                                           role="button"><i class="fas fa-download"></i>&nbsp; {{trans('Students_trans.Download')}}</a>

                                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                                                data-toggle="modal"
                                                                data-target="#Delete_img{{ $attachment->id }}"
                                                                title="{{ trans('Grades_trans.Delete') }}">{{trans('Students_trans.delete')}}
                                                        </button>

                                                    </td>
                                                </tr>
                                                @include('pages.Students.Delete_img')
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- ===== السجل الأكاديمي الزمني ===== --}}
                                <div class="tab-pane fade" id="academic-record" role="tabpanel" aria-labelledby="academic-tab">
                                    @if(!empty($profile['followUp']))
                                    <div class="alert alert-warning small">
                                        <i class="fas fa-triangle-exclamation"></i> <strong>تنبيه متابعة:</strong>
                                        <ul class="mb-0">@foreach($profile['followUp'] as $f)<li>{{ $f['msg'] }}</li>@endforeach</ul>
                                    </div>
                                    @endif
                                    <table class="table table-bordered table-hover" style="text-align:center">
                                        <thead class="table-light">
                                            <tr>
                                                <th>السنة الدراسية</th><th>المرحلة/الصف</th><th>الفصل</th><th>الشعبة</th>
                                                <th>المعدل</th><th>الحالة</th><th>المُعتمِد</th><th>التاريخ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($profile['history'] as $h)
                                            <tr class="{{ $h['status']==='current' ? 'table-success' : ($h['status']==='rejected' ? 'table-danger' : '') }}">
                                                <td>{{ $h['year'] }}</td>
                                                <td>{{ $h['grade'] }}</td>
                                                <td>{{ $h['classroom'] }}</td>
                                                <td>{{ $h['section'] }}</td>
                                                <td>{{ $h['average'] !== null ? number_format($h['average'],1) : '—' }}</td>
                                                <td><span class="badge bg-{{
                                                    $h['status']==='current' ? 'success' : ($h['status']==='approved' ? 'primary' : ($h['status']==='rejected' ? 'danger' : 'warning'))
                                                }}">{{ $h['status_ar'] }}</span></td>
                                                <td>{{ $h['reviewer'] ?? '—' }}</td>
                                                <td>{{ $h['date'] ? \Illuminate\Support\Carbon::parse($h['date'])->format('Y-m-d') : '—' }}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                {{-- ===== ملخص الحضور ===== --}}
                                <div class="tab-pane fade" id="attendance-summary" role="tabpanel" aria-labelledby="att-tab">
                                    @php $att = $profile['attendance']; @endphp
                                    @if($att['total'] === 0)
                                        <div class="alert alert-secondary">لا توجد سجلات حضور مسجلة لهذا الطالب.</div>
                                    @else
                                    <div class="row text-center mb-3">
                                        <div class="col"><div class="card card-statistics"><div class="card-body"><h3 class="text-success">{{ $att['present'] }}</h3><small>حاضر</small></div></div></div>
                                        <div class="col"><div class="card card-statistics"><div class="card-body"><h3 class="text-warning">{{ $att['late'] }}</h3><small>متأخر</small></div></div></div>
                                        <div class="col"><div class="card card-statistics"><div class="card-body"><h3 class="text-danger">{{ $att['absent'] }}</h3><small>غائب</small></div></div></div>
                                        <div class="col"><div class="card card-statistics"><div class="card-body"><h3 class="text-info">{{ $att['excused'] }}</h3><small>غياب مبرَّر</small></div></div></div>
                                        <div class="col"><div class="card card-statistics"><div class="card-body"><h3 class="text-primary">{{ $att['rate'] }}%</h3><small>نسبة الحضور</small></div></div></div>
                                    </div>
                                    @endif
                                </div>

                                {{-- ===== ملخص الدرجات ===== --}}
                                <div class="tab-pane fade" id="grades-summary" role="tabpanel" aria-labelledby="grades-tab">
                                    @php $gr = $profile['grades']; @endphp
                                    @if($gr['count'] === 0)
                                        <div class="alert alert-secondary">لا توجد درجات مسجلة لهذا الطالب.</div>
                                    @else
                                    <div class="mb-2"><strong>المعدل العام:</strong>
                                        <span class="badge bg-primary fs-6">{{ $gr['overall'] !== null ? number_format($gr['overall'],1) : '—' }}</span>
                                    </div>
                                    <table class="table table-bordered table-hover" style="text-align:center">
                                        <thead class="table-light"><tr><th>المادة</th><th>متوسط الدرجات</th><th>مجموع الدرجات</th><th>عدد الاختبارات</th></tr></thead>
                                        <tbody>
                                        @foreach($gr['subjects'] as $s)
                                            <tr class="{{ $s['avg'] < 50 ? 'table-danger' : '' }}">
                                                <td>{{ $s['subject'] }}</td>
                                                <td>{{ number_format($s['avg'],1) }}</td>
                                                <td>{{ number_format($s['total'],1) }}</td>
                                                <td>{{ $s['count'] }}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- row closed -->
@endsection
@section('js')
@toastr_js
@toastr_render
@endsection
