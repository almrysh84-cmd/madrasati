@extends('layouts.master')
@section('content')
<div dir="rtl" style="font-family:'Cairo',sans-serif; padding:20px;">
    <h2 style="text-align:center;color:#0d6efd;">جدول الحصص — الشعبة {{ $sectionId }}</h2>
    <p style="text-align:center;font-size:12px;color:#666;">العام الدراسي {{ $academicYear }}</p>
    <table style="width:100%;border-collapse:collapse;font-size:10px;">
        <thead><tr style="background:#0d6efd;color:#fff;">
            <th style="padding:4px;border:1px solid #ddd;">الفترة</th>
            @foreach($days as $d)<th style="padding:4px;border:1px solid #ddd;">{{ ['saturday'=>'السبت','sunday'=>'الأحد','monday'=>'الإثنين','tuesday'=>'الثلاثاء','wednesday'=>'الأربعاء','thursday'=>'الخميس','friday'=>'الجمعة'][$d] }}</th>@endforeach
        </tr></thead>
        <tbody>
        @foreach($periods as $p)
        <tr><td style="padding:3px;border:1px solid #ddd;font-weight:bold;">{{ $p->name_ar ?: 'حصة '.$p->number }}</td>
            @foreach($days as $d)
            @php $slot = $grid[$d][$p->id] ?? null; @endphp
            <td style="padding:3px;border:1px solid #ddd;text-align:center;">
                @if($slot){{ $slot->subject?->Name }}<br><small>{{ $slot->teacher?->Name }}</small>@else · @endif
            </td>
            @endforeach
        </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
