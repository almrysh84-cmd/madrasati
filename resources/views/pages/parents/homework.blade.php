@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        واجبات الأبناء
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        واجبات الأبناء
    @stop
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0" style="font-family: 'Cairo', sans-serif">
                        <i class="fas fa-book"></i> واجبات الأبناء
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
                        @if($homeworkByStudent[$student->id]->isEmpty())
                            <div class="alert alert-info">لا توجد واجبات حالياً.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover table-sm table-bordered text-center">
                                    <thead>
                                    <tr>
                                        <th>الواجب</th>
                                        <th>المادة</th>
                                        <th>المعلم</th>
                                        <th>تاريخ التسليم</th>
                                        <th>الدرجة</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($homeworkByStudent[$student->id] as $homework)
                                        <tr>
                                            <td>{{ $homework->getTranslation('title', 'ar') }}</td>
                                            <td>{{ $homework->subject?->getTranslation('name', 'ar') ?? '-' }}</td>
                                            <td>{{ $homework->teacher?->getTranslation('name', 'ar') ?? '-' }}</td>
                                            <td>{{ $homework->due_date }}</td>
                                            <td>{{ $homework->score }}</td>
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
