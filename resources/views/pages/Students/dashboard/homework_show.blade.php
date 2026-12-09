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
                                    @php $typeMap = ['file' => 'ملف', 'image' => 'صورة', 'question' => 'أسئلة']; @endphp
                                    {{ $typeMap[$homework->type] ?? $homework->type }}
                                </div>
                            </div>

                            @if($homework->getTranslation('description', 'ar'))
                                <div class="mb-3">
                                    <strong>التعليمات:</strong>
                                    <p class="mt-1">{!! nl2br(e($homework->getTranslation('description', 'ar'))) !!}</p>
                                </div>
                            @endif

                            {{-- ملف الواجب الذي رفعه المعلم (للنوع file/image) --}}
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

                    {{-- ===== حالة التسليم ===== --}}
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
                                    <p>درجتك: <strong>{{ $submission->score }}</strong>
                                        @if($submission->max_score) من {{ $submission->max_score }} @endif
                                    </p>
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
                            <div class="card">
                                <div class="card-header alert-success">
                                    <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">أسئلة الواجب</h5>
                                </div>
                                <div class="card-body" style="font-family: 'Cairo', sans-serif">
                                    <form action="{{ route('student.homework.submit', $homework->id) }}" method="post">
                                        @csrf
                                        @foreach($homework->questions as $idx => $q)
                                            <div class="mb-4 p-3 border rounded">
                                                <h6>
                                                    <strong>السؤال {{ $idx + 1 }}:</strong> {{ $q->title }}
                                                    @if($q->score)
                                                        <span class="badge badge-info">{{ $q->score }} درجة</span>
                                                    @endif
                                                </h6>
                                                @php
                                                    $isChoice = in_array($q->question_type, ['mcq_single', 'true_false'], true);
                                                    $opts = $q->options_array;
                                                @endphp
                                                @if($isChoice)
                                                    <div class="mt-2">
                                                        @foreach($opts as $opt)
                                                            <div class="form-check mb-2">
                                                                <label class="form-check-label" style="font-size:1.05rem; cursor:pointer">
                                                                    <input class="form-check-input" type="radio"
                                                                           name="answer_{{ $q->id }}" value="{{ $opt }}" required>
                                                                    {{ $opt }}
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    {{-- سؤال مقالي --}}
                                                    <textarea class="form-control mt-2" rows="3"
                                                              name="answer_{{ $q->id }}"
                                                              placeholder="اكتب إجابتك هنا..."></textarea>
                                                @endif
                                            </div>
                                        @endforeach
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-paper-plane"></i> تسليم الواجب
                                        </button>
                                    </form>
                                </div>
                            </div>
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
