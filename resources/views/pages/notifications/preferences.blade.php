@extends('layouts.master')
@section('content')
<div class="container py-3" dir="rtl">
    <div class="card shadow-sm">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-cog"></i> تفضيلات الإشعارات</h5></div>
        <div class="card-body" wire:submit.prevent="savePreferences">
            @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
            <form action="{{ route('notifications.preferences.save') }}" method="POST">
                @csrf
                <h6 class="text-muted small">القنوات</h6>
                <div class="row mb-3 small">
                    <div class="col-6"><div class="form-check"><input type="checkbox" name="channel_database" class="form-check-input" id="cd" {{ $pref->channel_database?'checked':'' }}><label class="form-check-label" for="cd">قاعدة البيانات</label></div></div>
                    <div class="col-6"><div class="form-check"><input type="checkbox" name="channel_broadcast" class="form-check-input" id="cb" {{ $pref->channel_broadcast?'checked':'' }}><label class="form-check-label" for="cb">بث فوري (Pusher)</label></div></div>
                </div>
                <h6 class="text-muted small">أنواع الإشعارات</h6>
                <div class="row small">
                    @php $types = ['fee'=>'رسوم','grade'=>'درجات','violation'=>'مخالفات','attendance'=>'حضور','payment'=>'مدفوعات','announcement'=>'إعلانات']; @endphp
                    @foreach($types as $k=>$label)
                    <div class="col-6 col-md-4 mb-2"><div class="form-check"><input type="checkbox" name="type_{{ $k }}" class="form-check-input" id="t{{ $k }}" {{ $pref->{'type_'.$k}?'checked':'' }}><label class="form-check-label" for="t{{ $k }}">{{ $label }}</label></div></div>
                    @endforeach
                </div>
                <button class="btn btn-primary btn-sm mt-2"><i class="fas fa-save"></i> حفظ التفضيلات</button>
            </form>
        </div>
    </div>
</div>
@endsection
