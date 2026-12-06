@extends('layouts.app')
@section('content')
<div class="container py-3">
    <h4>خطة المنهج الدراسي</h4>
    <p class="text-muted small">إعداد المواد والصفوف والفصول لكل مدرسة. يُنشأ تلقائياً عند إنشاء مدرسة جديدة من القالب المركزي، وقابل للتعديل بالكامل من إدارة المدرسة.</p>
    <div class="list-group">
        <a href="{{ route('curriculum.years') }}" class="list-group-item list-group-item-action">الأعوام الدراسية والفصول</a>
        <a href="{{ route('curriculum.subjects') }}" class="list-group-item list-group-item-action">دليل المواد (تفعيل/تعطيل/إضافة)</a>
        <a href="{{ route('curriculum.items') }}" class="list-group-item list-group-item-action">المواد المقررة لكل صف/فصل (الشاشة الرئيسية)</a>
        <a href="{{ route('curriculum.cascade') }}" class="list-group-item list-group-item-action">منتقي المواد المتدرج (لإسناد المعلم)</a>
        @if(auth()->user()->role === 'super_admin')
        <a href="{{ route('curriculum.apply') }}" class="list-group-item list-group-item-action">إعادة تطبيق القالب (مدير مركزي)</a>
        @endif
    </div>
</div>
@endsection
