@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif;padding:20px;border:2px solid #0d6efd;margin:10px;">
  <h3 style="text-align:center;color:#0d6efd;">كشف درجات تراكمي</h3>
  <table style="width:100%;font-size:12px;margin-bottom:10px;"><tr>
    <td><strong>الطالب:</strong> {{ $student->name }}</td><td><strong>المرحلة:</strong> {{ $student->grade?->Name }}</td><td><strong>الشعبة:</strong> {{ $student->section?->Name_Section }}</td>
  </tr></table>
  <table style="width:100%;border-collapse:collapse;font-size:11px;">
    <thead><tr style="background:#0d6efd;color:#fff;"><th style="padding:5px;border:1px solid #ddd;">المادة</th><th style="padding:5px;border:1px solid #ddd;">الدرجة</th></tr></thead>
    <tbody>@foreach($grades as $g)<tr><td style="padding:4px;border:1px solid #ddd;">{{ $g->subject?->name }}</td><td style="padding:4px;border:1px solid #ddd;text-align:center;">{{ $g->score }}</td></tr>@endforeach</tbody>
  </table>
</div>
@endsection
