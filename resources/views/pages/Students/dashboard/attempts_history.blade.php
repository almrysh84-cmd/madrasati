@extends('layouts.master')
@section('css')
    @toastr_css
    @section('title')
        سجل محاولاتي
    @stop
@endsection
@section('page-header')
    @section('PageTitle')
        سجل محاولاتي
    @stop
@endsection
@section('content')
    <style>
        .at-card {
            border: 0; border-radius: 18px;
            box-shadow: 0 12px 34px rgba(49,46,129,.16); overflow: hidden;
            font-family: 'Cairo', sans-serif;
        }
        .at-hero {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 55%, #ec4899 100%);
            color: #fff; padding: 18px 22px;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
        }
        @media print {
            .no-print, nav, footer, .sidebar, .page-header { display: none !important; }
            body { background: #fff !important; }
            .at-card { box-shadow: none; }
            .print-header { display: block !important; text-align: center; margin-bottom: 14px; }
        }
        .print-header { display: none; }
    </style>
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="at-card card card-statistics h-100">
                <div class="at-hero">
                    <span style="font-size:1.25rem; font-weight:700"><i class="fas fa-history"></i> سجل محاولات الاختبارات</span>
                    <button type="button" class="btn btn-sm no-print" style="background:rgba(255,255,255,.22); color:#fff; border-radius:999px; padding:6px 16px"
                            onclick="window.print()">
                        <i class="fas fa-print"></i> طباعة البطاقة (PDF)
                    </button>
                </div>
                <div class="card-body">
                    <div class="print-header">
                        <h4>سجل محاولات الاختبارات</h4>
                        <p>{{ auth()->user()->name }} — تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</p>
                    </div>
                    @if(session('message'))
                        <div class="alert alert-success">{{ session('message') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-hover table-sm table-bordered" style="text-align:center">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>الاختبار</th>
                                <th>المادة</th>
                                <th>المحاولة</th>
                                <th>الحالة</th>
                                <th>الدرجة</th>
                                <th>المدة</th>
                                <th>التاريخ</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($attempts as $attempt)
                                @php
                                    $duration = $attempt->started_at && $attempt->submitted_at
                                        ? round($attempt->started_at->diffInMinutes($attempt->submitted_at, true), 1) : null;
                                    // عزل النتيجة حسب إعدادات الاختبار (إخفاء الدرجات)
                                    $showScore = $attempt->quizze->show_answers === 'immediately';
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $attempt->quizze->getTranslation('name', 'ar') }}</td>
                                    <td>{{ $attempt->quizze->subject ? $attempt->quizze->subject->name : '—' }}</td>
                                    <td>{{ $attempt->attempt_number }}</td>
                                    <td>
                                        @if($attempt->status === 'terminated')
                                            <span class="badge badge-danger">أنهىها المعلم</span>
                                        @else
                                            <span class="badge badge-success">مكتملة</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($showScore)
                                            <strong>{{ $attempt->score }}</strong>
                                        @else
                                            <span class="text-muted">— (بعد سماح المعلم)</span>
                                        @endif
                                    </td>
                                    <td>{{ $duration !== null ? $duration . ' د' : '—' }}</td>
                                    <td><small>{{ optional($attempt->submitted_at)->format('Y-m-d H:i') }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-muted">لم تؤدّ أي اختبارات بعد</td></tr>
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
