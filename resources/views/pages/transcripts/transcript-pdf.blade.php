@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif; padding:24px; border:2px solid #0d6efd; margin:10px;">
    <div style="text-align:center;">
        @if($logo ?? null)<img src="{{ $logo }}" style="height:60px;">@endif
        <h3 style="margin:4px 0;">{{ $schoolName }}</h3>
        <h4 style="color:#0d6efd; margin:0;">كشف درجات تراكمي (Transcript)</h4>
        <hr style="border:1px solid #0d6efd;">
    </div>
    <table style="width:100%; font-size:13px; margin-bottom:12px;">
        <tr>
            <td><strong>اسم الطالب:</strong> {{ $student->name }}</td>
            <td><strong>المرحلة:</strong> {{ $student->grade?->Name }}</td>
            <td><strong>الفصل:</strong> {{ $student->classroom?->Name_Class }}</td>
            <td><strong>الشعبة:</strong> {{ $student->section?->Name_Section }}</td>
        </tr>
    </table>
    <table style="width:100%; border-collapse:collapse; font-size:12px;">
        <thead><tr style="background:#0d6efd;color:#fff;">
            <th style="padding:6px;border:1px solid #ddd;">المادة</th>
            <th style="padding:6px;border:1px solid #ddd;">الدرجة</th>
            <th style="padding:6px;border:1px solid #ddd;">التقدير</th>
        </tr></thead>
        <tbody>
        @foreach($grades as $g)
        <tr><td style="padding:5px;border:1px solid #ddd;">{{ $g->subject?->name }}</td>
            <td style="padding:5px;border:1px solid #ddd;text-align:center;">{{ $g->score }}</td>
            <td style="padding:5px;border:1px solid #ddd;text-align:center;">{{ \App\Services\TranscriptService::gradeText((float)$g->score) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div style="margin-top:14px; display:flex; justify-content:space-between;">
        <div><strong>المعدّل التراكمي:</strong> {{ $gpa ?? '-' }} / 100</div>
        <div><strong>التقدير العام:</strong> {{ $gpa ? \App\Services\TranscriptService::gradeText($gpa) : '-' }}</div>
        <div><strong>الترتيب في الشعبة:</strong> {{ $rank['rank'] ?? '-' }} / {{ $rank['total_students'] ?? '-' }}</div>
    </div>
    <div style="margin-top:40px; display:flex; justify-content:space-around; font-size:12px;">
        @foreach($signatures as $sig)
        <div style="text-align:center;"><div style="border-top:1px solid #333; width:160px; padding-top:4px;">{{ $sig }}</div></div>
        @endforeach
    </div>
</div>
@endsection
