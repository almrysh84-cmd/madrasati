@extends('layouts.master')
@section('css')
    @toastr_css
@section('title')
    تسليمات الواجب
@stop
@endsection
@section('page-header')
@section('PageTitle')
    تسليمات: <span class="text-danger">{{ $homework->getTranslation('title','ar') }}</span>
@stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">
                    <a href="{{ route('homework.show', $homework->id) }}" class="btn btn-secondary btn-sm mb-3">
                        <i class="fas fa-arrow-right"></i> رجوع للواجب
                    </a>

                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" style="text-align:center">
                            <thead>
                                <tr class="alert-success">
                                    <th>#</th>
                                    <th>الطالب</th>
                                    <th>الحالة</th>
                                    <th>الدرجة</th>
                                    <th>تاريخ التسليم</th>
                                    <th>الإجابات / الملف</th>
                                    <th>التقييم</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($submissions as $i => $sub)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $sub->student ? $sub->student->getTranslation('name','ar') : '-' }}</td>
                                    <td>
                                        @if($sub->status === 'graded')
                                            <span class="badge badge-success">مقيّم</span>
                                        @elseif($sub->status === 'needs_review')
                                            <span class="badge badge-warning">يحتاج مراجعة</span>
                                        @else
                                            <span class="badge badge-info">مُسلَّم</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sub->score !== null)
                                            {{ $sub->score }} @if($sub->max_score) / {{ $sub->max_score }} @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $sub->submitted_at ? $sub->submitted_at->format('Y-m-d H:i') : '-' }}</td>
                                    <td>
                                        @if($sub->file_path)
                                            <a href="{{ route('homework.submission.download', $sub->id) }}"
                                               class="btn btn-sm btn-primary" target="_blank">
                                                <i class="fa fa-download"></i> ملف الإجابة
                                            </a>
                                        @elseif($sub->answers)
                                            <button class="btn btn-sm btn-info" type="button"
                                                    data-toggle="collapse" data-target="#answers-{{ $sub->id }}">
                                                عرض الإجابات
                                            </button>
                                            <div class="collapse" id="answers-{{ $sub->id }}">
                                                <ul class="text-right mt-2" style="font-size:0.9rem">
                                                    @php
                                                        $questions = $homework->questions->keyBy('id');
                                                    @endphp
                                                    @foreach($sub->answers as $qid => $ans)
                                                        @if($questions->has($qid))
                                                            <li><strong>{{ $questions[$qid]->title }}:</strong>
                                                                @php
                                                                    $isChoice = in_array($questions[$qid]->question_type, ['mcq_single','true_false'], true);
                                                                    $ok = false;
                                                                    if($isChoice && $ans !== '') {
                                                                        $correct = array_map('mb_strtolower', array_map('trim', $questions[$qid]->correct_array));
                                                                        $ok = in_array(mb_strtolower(trim((string)$ans)), $correct, true);
                                                                    }
                                                                @endphp
                                                                {{ $ans ?: '(فارغ)' }}
                                                                @if($isChoice && $ans !== '')
                                                                    @if($ok) <span class="text-success">✓</span>
                                                                    @else <span class="text-danger">✗</span> @endif
                                                                @endif
                                                            </li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($homework->is_graded)
                                            <form action="{{ route('homework.submission.grade', $sub->id) }}" method="post">
                                                @csrf
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="score" class="form-control"
                                                           value="{{ $sub->score !== null ? $sub->score : '' }}"
                                                           min="0" step="0.5" placeholder="الدرجة" style="max-width:80px">
                                                    <div class="input-group-append">
                                                        <button class="btn btn-success" type="submit">حفظ</button>
                                                    </div>
                                                </div>
                                                <input type="text" name="teacher_feedback" class="form-control form-control-sm mt-1"
                                                       value="{{ $sub->teacher_feedback }}" placeholder="ملاحظة" style="max-width:180px">
                                            </form>
                                        @else
                                            <form action="{{ route('homework.submission.grade', $sub->id) }}" method="post">
                                                @csrf
                                                <input type="hidden" name="score" value="">
                                                <input type="text" name="teacher_feedback" class="form-control form-control-sm"
                                                       value="{{ $sub->teacher_feedback }}" placeholder="ملاحظة المعلم" style="max-width:180px">
                                                <button class="btn btn-sm btn-success mt-1" type="submit">حفظ الملاحظة</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="alert-info">لا توجد تسليمات بعد</td>
                                </tr>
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
