@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        اختبارات الأبناء
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        اختبارات الأبناء
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-file-alt"></i> اختبارات الأبناء
                    </h5>
                </div>
                <div class="card-body" style="font-family: 'Cairo', sans-serif">
                    @forelse($students as $student)
                        <h5 class="mt-2 mb-3">
                            <i class="fas fa-user-graduate text-primary"></i>
                            {{ $student->getTranslation('name', 'ar') }}
                            <small class="text-muted">
                                — {{ $student->grade?->getTranslation('Name', 'ar') }}
                                / {{ $student->classroom?->getTranslation('Name_Class', 'ar') }}
                                / {{ $student->section?->getTranslation('Name_Section', 'ar') }}
                            </small>
                        </h5>
                        @if($quizzesByStudent[$student->id]->isEmpty())
                            <div class="alert alert-info">لا توجد اختبارات حالياً.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered text-center">
                                    <thead>
                                    <tr>
                                        <th>الاختبار</th>
                                        <th>المادة</th>
                                        <th>المعلم</th>
                                        <th>الدرجة المحصلة</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($quizzesByStudent[$student->id] as $quiz)
                                        @php
                                            $degree = \App\Models\Degree::where('quizze_id', $quiz->id)
                                                ->where('student_id', $student->id)->first();
                                        @endphp
                                        <tr>
                                            <td>{{ $quiz->getTranslation('name', 'ar') }}</td>
                                            <td>{{ $quiz->subject?->getTranslation('name', 'ar') ?? '-' }}</td>
                                            <td>{{ $quiz->teacher?->getTranslation('name', 'ar') ?? '-' }}</td>
                                            <td>
                                                @if($degree)
                                                    {{ $degree->score }}
                                                @else
                                                    <span class="badge badge-warning">لم يؤدِّه بعد</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <hr>
                    @empty
                        <div class="alert alert-warning">لا يوجد أبناء مسجلين.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
@section('js')
    @toastr_js
    @toastr_render
@endsection
