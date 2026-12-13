@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
    استيراد أسئلة من Excel
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
    استيراد أسئلة من Excel
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">

                    @if(session()->has('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>{{ session()->get('error') }}</strong>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <strong>تعذّر الاستيراد:</strong>
                            <ul class="mb-0">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <h4 class="mb-3" style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-file-excel text-success"></i>
                        استيراد أسئلة من Excel — {{ $quiz->getTranslation('name', 'ar') }}
                    </h4>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        الأسئلة الحالية: <strong>{{ $questionsCount }}</strong> —
                        مجموع الدرجات: <strong>{{ $totalScore }}</strong>
                        <hr>
                        <strong>الخطوات:</strong>
                        <ol class="mb-0 mt-1">
                            <li>نزّل القالب بالزر الأخضر أدناه.</li>
                            <li>املأ صفًا لكل سؤال: النص، النوع (اختيار من متعدد / صح / خطأ)، الخيارات، الإجابة الصحيحة، والدرجة (اتركها فارغة = 0.5).</li>
                            <li>ارفع الملف هنا — الأسئلة تُضاف للاختبار مباشرة دون كتابة يدوية.</li>
                        </ol>
                    </div>

                    <div class="mb-3">
                        <a href="{{ route('questions.import.template') }}" class="btn btn-success btn-lg" role="button">
                            <i class="fas fa-download"></i> تحميل قالب Excel
                        </a>
                    </div>

                    <form action="{{ route('questions.import.store', $quiz->id) }}" method="post" enctype="multipart/form-data" autocomplete="off">
                        @csrf
                        <div class="form-group">
                            <label style="font-weight: bold;">
                                <i class="fas fa-upload text-primary"></i>
                                ملف الأسئلة (xlsx / xls / csv)
                            </label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <small class="text-muted">لا تُغيّر أسماء أعمدة السطر الأول في القالب.</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-cloud-upload-alt"></i> استيراد وربط بالاختبار
                        </button>
                        <a href="{{ route('quizzes.index') }}" class="btn btn-secondary">رجوع للاختبارات</a>
                    </form>

                </div>
            </div>
        </div>
    </div>
@endsection
