@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family: 'Cairo', sans-serif; padding: 20px;">
    <div style="text-align:center; border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 20px;">
        <h2 style="color:#0d6efd; margin:0;">كشف حساب الطالب</h2>
        <div style="font-size: 13px; color:#666;">{{ config('app.name') }} — العام الدراسي {{ $assignments->first()?->academic_year }}</div>
    </div>
    <table style="width:100%; font-size:13px; margin-bottom:15px;">
        <tr>
            <td><strong>اسم الطالب:</strong> {{ $student->name }}</td>
            <td><strong>المرحلة:</strong> {{ $student->grade?->Name ?? '-' }}</td>
            <td><strong>الفصل:</strong> {{ $student->classroom?->Name ?? '-' }}</td>
        </tr>
    </table>
    <table style="width:100%; border-collapse: collapse; font-size:12px;">
        <thead>
            <tr style="background:#0d6efd; color:#fff;">
                <th style="padding:6px; border:1px solid #ddd;">نوع الرسوم</th>
                <th style="padding:6px; border:1px solid #ddd;">الفصل/الشهر</th>
                <th style="padding:6px; border:1px solid #ddd;">المبلغ المستحق</th>
                <th style="padding:6px; border:1px solid #ddd;">المدفوع</th>
                <th style="padding:6px; border:1px solid #ddd;">المتبقي</th>
                <th style="padding:6px; border:1px solid #ddd;">الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($assignments as $a)
            <tr>
                <td style="padding:5px; border:1px solid #ddd;">{{ $a->feeType?->name_ar }}</td>
                <td style="padding:5px; border:1px solid #ddd;">{{ $a->term }} {{ $a->month }}</td>
                <td style="padding:5px; border:1px solid #ddd;">{{ number_format($a->amount, 2) }}</td>
                <td style="padding:5px; border:1px solid #ddd;">{{ number_format($a->paid_amount, 2) }}</td>
                <td style="padding:5px; border:1px solid #ddd;">{{ number_format($a->remaining, 2) }}</td>
                <td style="padding:5px; border:1px solid #ddd;">{{ ['unpaid'=>'غير مدفوع','partial'=>'جزئي','paid'=>'مدفوع'][$a->status] }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="font-weight:bold; background:#f8f9fa;">
                <td colspan="2" style="padding:6px; border:1px solid #ddd;">الإجمالي</td>
                <td style="padding:6px; border:1px solid #ddd;">{{ number_format($assignments->sum('amount'), 2) }}</td>
                <td style="padding:6px; border:1px solid #ddd;">{{ number_format($assignments->sum('paid_amount'), 2) }}</td>
                <td style="padding:6px; border:1px solid #ddd;">{{ number_format($assignments->sum('amount') - $assignments->sum('paid_amount'), 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection
