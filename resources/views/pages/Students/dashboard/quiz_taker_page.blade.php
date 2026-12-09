@extends('layouts.master')

@section('css')
    @toastr_css
    @section('title')
        اختبار: {{ $quiz->getTranslation('name', 'ar') }}
    @stop
@endsection

@section('page-header')
    @section('PageTitle')
        أداء الاختبار
    @stop
@endsection

@section('content')
    <div class="row">
        <div class="col-md-10 offset-md-1 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-success text-white">
                    <a href="{{ route('student_exams.index') }}" class="btn btn-sm btn-light ml-2">
                        <i class="fas fa-arrow-right"></i> رجوع
                    </a>
                    <span style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-file-alt"></i>
                        اختبار: {{ $quiz->getTranslation('name', 'ar') }}
                    </span>
                </div>
                <div class="card-body" style="font-family: 'Cairo', sans-serif;">

                    @if(session('message'))
                        <div class="alert alert-success">{{ session('message') }}</div>
                    @endif

                    @if($degree)
                        {{-- نتيجة محفوظة: المعلم يعيد فتح الاختبار من لوحته عند الحاجة --}}
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <h4>لقد أدّيت هذا الاختبار</h4>
                            <p class="text-muted">درجتك المسجلة: <strong>{{ $degree->score }}</strong>
                                @if($degree->note)
                                    <br><small class="text-warning">{{ $degree->note }}</small>
                                @endif
                            </p>
                            <a href="{{ route('student_exams.index') }}" class="btn btn-success">
                                <i class="fas fa-list"></i> عودة لقائمة الاختبارات
                            </a>
                        </div>
                    @elseif($quiz->questions->isEmpty())
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            لا توجد أسئلة في هذا الاختبار بعد. سيضيفها المعلم قريباً.
                        </div>
                    @else
                        <form action="{{ route('student.take_quiz.submit', $quiz->id) }}" method="post">
                            @csrf
                            @php
                                // خيارات السؤال: true_false → صح/خطأ، وإلا options_json
                                // إن وُجد، وإلا من الحقل answers مفصولة بـ" - ".
                                $optionsOf = function ($question) {
                                    if ($question->question_type === 'true_false') {
                                        return ['صح', 'خطأ'];
                                    }
                                    if (!empty($question->options_json) && is_array($question->options_json)) {
                                        return array_values($question->options_json);
                                    }
                                    return array_values(array_filter(array_map('trim', explode(' - ', (string) $question->answers))));
                                };
                                $isChoice = function ($t) {
                                    return in_array($t, ['mcq_single', 'mcq_multiple', 'true_false'], true);
                                };
                            @endphp
                            @foreach($quiz->questions as $question)
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h5 class="mb-3">
                                            {{ $loop->iteration }}. {{ $question->title }}
                                            <span class="badge badge-info float-left">{{ $question->score }} درجة</span>
                                        </h5>
                                        @if($isChoice($question->question_type))
                                            @foreach($optionsOf($question) as $option)
                                                <div class="form-check mb-2">
                                                    <label class="form-check-label"
                                                           style="font-size: 1.05rem; cursor: pointer">
                                                        <input class="form-check-input" type="radio"
                                                               name="answer_{{ $question->id }}"
                                                               value="{{ $option }}">
                                                        {{ $option }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        @else
                                            {{-- سؤال مقالي/إجابة مباشرة: يصححه المعلم يدوياً --}}
                                            <textarea class="form-control" rows="3"
                                                      name="answer_{{ $question->id }}"
                                                      placeholder="اكتب إجابتك هنا..."></textarea>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-paper-plane"></i> تسليم الاختبار
                            </button>
                        </form>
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
