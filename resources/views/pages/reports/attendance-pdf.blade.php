@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif;padding:20px;">
  <h3 style="text-align:center;color:#0d6efd;">تقرير الحضور</h3>
  <p style="text-align:center;font-size:12px;">الطالب: {{ $student->name }} — {{ $student->grade?->Name }} / {{ $student->section?->Name_Section }}</p>
  <table style="width:100%;border-collapse:collapse;font-size:11px;">
    <thead><tr style="background:#0d6efd;color:#fff;"><th style="padding:4px;border:1px solid #ddd;">التاريخ</th><th style="padding:4px;border:1px solid #ddd;">الحالة</th></tr></thead>
    <tbody>@foreach($rows as $r)<tr><td style="padding:3px;border:1px solid #ddd;">{{ $r->date }}</td><td style="padding:3px;border:1px solid #ddd;">{{ $r->status }}</td></tr>@endforeach</tbody>
  </table>
</div>
@endsection
