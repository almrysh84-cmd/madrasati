@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between">
            <h5 class="mb-0 text-primary"><i class="fas fa-scroll"></i> كشف درجات: {{ $student->name }}</h5>
            <div class="btn-group">
                <a href="{{ route('transcript.pdf', $student->id) }}" class="btn btn-outline-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
                <a href="{{ route('transcript.pdf', $student->id) }}?signatures=مدير المدرسة,مرشد,أمين السر" class="btn btn-outline-secondary btn-sm">PDF بتوقيعات</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead class="table-light"><tr><th>المادة</th><th>الدرجة</th><th>التقدير</th></tr></thead>
                <tbody>
                @foreach($grades as $g)
                <tr><td>{{ $g->subject?->Name }}</td><td>{{ $g->score }}</td>
                    <td><span class="badge bg-primary">{{ \App\Services\TranscriptService::gradeText((float)$g->score) }}</span></td></tr>
                @endforeach
                </tbody>
            </table>
            <div class="d-flex justify-content-between mt-3">
                <div><strong>المعدّل:</strong> {{ $gpa ?? '-' }} / 100</div>
                <div><strong>التقدير العام:</strong> {{ $gpa ? \App\Services\TranscriptService::gradeText($gpa) : '-' }}</div>
                <div><strong>الترتيب في الشعبة:</strong> {{ $rank['rank'] ?? '-' }} / {{ $rank['total_students'] ?? '-' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
