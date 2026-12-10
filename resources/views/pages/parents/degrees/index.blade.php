@extends('layouts.master')
@section('css')
    @section('title')
        تقديرات الطالب
    @stop
@endsection
@section('page-header')
    <!-- breadcrumb -->
    @section('PageTitle')
        تقديرات الطالب
    @stop
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card card-statistics h-100">
                <div class="card-body">

                    <h4 class="mb-3">تقديرات الطالب: {{ $student->name ?? '' }}</h4>

                    @if($degrees->isEmpty() && $submissions->isEmpty())
                        <div class="alert alert-info text-center" role="alert">
                            لا توجد تقديرات مسجَّلة لهذا الطالب حتى الآن. ستظهر نتائج الاختبارات
                            وتقديرات الواجبات هنا فور تقييمها من قِبَل المعلمين.
                        </div>
                    @endif

                    @if($degrees->isNotEmpty())
                        <h5 class="mt-4 mb-2">نتائج الاختبارات</h5>
                        <div class="col-xl-12 mb-30">
                            <div class="card card-statistics h-100">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm table-bordered p-0"
                                               data-page-length="50"
                                               style="text-align: center">
                                            <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>اسم الاختبار</th>
                                                <th>المادة</th>
                                                <th>الدرجة</th>
                                                <th>تاريخ الإجراء</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($degrees as $degree)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $degree->quizze->name ?? '—' }}</td>
                                                    <td>{{ $degree->quizze->subject->name ?? '—' }}</td>
                                                    <td>{{ $degree->score }}</td>
                                                    <td>{{ $degree->date }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($submissions->isNotEmpty())
                        <h5 class="mt-4 mb-2">تقديرات الواجبات</h5>
                        <div class="col-xl-12 mb-30">
                            <div class="card card-statistics h-100">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm table-bordered p-0"
                                               data-page-length="50"
                                               style="text-align: center">
                                            <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>عنوان الواجب</th>
                                                <th>المادة</th>
                                                <th>الدرجة المحقَّقة</th>
                                                <th>الدرجة العظمى</th>
                                                <th>الحالة</th>
                                                <th>تاريخ التسليم</th>
                                                <th>ملاحظة المعلم</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($submissions as $sub)
                                                @php
                                                    $statusLabel = [
                                                        'submitted' => 'سلِّم',
                                                        'graded' => 'مقيَّم',
                                                        'needs_review' => 'قيد المراجعة',
                                                    ][$sub->status] ?? $sub->status;
                                                @endphp
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $sub->homework->title ?? '—' }}</td>
                                                    <td>{{ $sub->homework->subject->name ?? '—' }}</td>
                                                    <td>{{ $sub->score ?? '—' }}</td>
                                                    <td>{{ $sub->max_score ?? $sub->homework->score ?? '—' }}</td>
                                                    <td>{{ $statusLabel }}</td>
                                                    <td>{{ $sub->submitted_at ?? '—' }}</td>
                                                    <td>{{ $sub->teacher_feedback ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->
@endsection
@section('js')

@endsection
