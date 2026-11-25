@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif; padding:20px;">
    <h2 style="color:#dc3545; text-align:center;">تقرير المخالفات السلوكية — {{ $month }}</h2>
    <h4 class="text-center text-muted small">لوحة أكثر الطلاب مخالفات</h4>
    <table style="width:100%; border-collapse:collapse; font-size:12px; margin-bottom:20px;">
        <thead><tr style="background:#dc3545;color:#fff;">
            <th style="padding:6px;border:1px solid #ddd;">#</th><th style="padding:6px;border:1px solid #ddd;">الطالب</th>
            <th style="padding:6px;border:1px solid #ddd;">مجموع النقاط</th><th style="padding:6px;border:1px solid #ddd;">عدد المخالفات</th>
        </tr></thead>
        <tbody>
        @foreach($top as $i=>$t)
        <tr><td style="padding:5px;border:1px solid #ddd;">{{ $i+1 }}</td>
            <td style="padding:5px;border:1px solid #ddd;">{{ $t['name'] }}</td>
            <td style="padding:5px;border:1px solid #ddd;">{{ $t['total'] }}</td>
            <td style="padding:5px;border:1px solid #ddd;">{{ $t['count'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <h4 class="text-muted small">تفاصيل المخالفات</h4>
    <table style="width:100%; border-collapse:collapse; font-size:11px;">
        <thead><tr style="background:#6c757d;color:#fff;">
            <th style="padding:5px;border:1px solid #ddd;">التاريخ</th><th style="padding:5px;border:1px solid #ddd;">الطالب</th>
            <th style="padding:5px;border:1px solid #ddd;">النوع</th><th style="padding:5px;border:1px solid #ddd;">الخطورة</th>
            <th style="padding:5px;border:1px solid #ddd;">الإجراء</th>
        </tr></thead>
        <tbody>
        @foreach($rows as $v)
        <tr><td style="padding:4px;border:1px solid #ddd;">{{ $v->occurred_on->format('Y-m-d') }}</td>
            <td style="padding:4px;border:1px solid #ddd;">{{ $v->student?->name }}</td>
            <td style="padding:4px;border:1px solid #ddd;">{{ $v->type?->name_ar }}</td>
            <td style="padding:4px;border:1px solid #ddd;">{{ ['low'=>'منخفض','medium'=>'متوسط','high'=>'عالٍ'][$v->severity] }}</td>
            <td style="padding:4px;border:1px solid #ddd;">{{ $v->action_taken_ar }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
