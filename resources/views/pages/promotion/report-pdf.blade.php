@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif;padding:20px;text-align:center;">
  <h2 style="color:#0d6efd;">تقرير الترقية — {{ $year?->name }}</h2>
  <table style="margin:20px auto;border-collapse:collapse;font-size:14px;">
    <tr><th style="padding:8px 20px;border:1px solid #ddd;background:#0d6efd;color:#fff;">المُرقّى</th><td style="padding:8px 20px;border:1px solid #ddd;">{{ $stats['promoted'] }}</td></tr>
    <tr><th style="padding:8px 20px;border:1px solid #ddd;background:#0d6efd;color:#fff;">المعيدون</th><td style="padding:8px 20px;border:1px solid #ddd;">{{ $stats['repeated'] }}</td></tr>
    <tr><th style="padding:8px 20px;border:1px solid #ddd;background:#0d6efd;color:#fff;">المتخرجون</th><td style="padding:8px 20px;border:1px solid #ddd;">{{ $stats['graduated'] }}</td></tr>
  </table>
</div>
@endsection
