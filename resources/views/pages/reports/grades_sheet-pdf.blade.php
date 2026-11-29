@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif;padding:20px;">
  <h3 style="text-align:center;color:#0d6efd;">كشف الدرجات</h3>
  <p style="text-align:center;font-size:12px;">الطالب: {{ $student->name }} — {{ $student->grade?->Name }}</p>
  <table style="width:100%;border-collapse:collapse;font-size:11px;">
    <thead><tr style="background:#0d6efd;color:#fff;"><th style="padding:4px;border:1px solid #ddd;">المادة</th><th style="padding:4px;border:1px solid #ddd;">الدرجة</th><th style="padding:4px;border:1px solid #ddd;">الفصل</th></tr></thead>
    <tbody>@foreach($grades as $g)<tr><td style="padding:3px;border:1px solid #ddd;">{{ $g->subject?->name }}</td><td style="padding:3px;border:1px solid #ddd;">{{ $g->score }}</td><td style="padding:3px;border:1px solid #ddd;">{{ $g->term }}</td></tr>@endforeach</tbody>
  </table>
</div>
@endsection
