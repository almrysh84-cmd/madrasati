@extends('layouts.master')
@section('title', 'المستخدمون والصلاحيات')
@section('PageTitle', 'إدارة المستخدمين والصلاحيات')
@section('content')
<div class="row">
    <div class="col-md-12 mb-30">
        <div class="card card-statistics h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:10px">
                    <h4 class="card-title">حسابات الإدارة <small class="text-muted">(عبر كل المدارس)</small></h4>
                    <a href="{{ route('users.create') }}" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> حساب جديد</a>
                </div>

                @if(session('message'))<div class="alert alert-info">{{ session('message') }}</div>@endif

                {{-- فلاتر --}}
                <form method="GET" class="mb-3">
                    <div class="row">
                        <div class="col-md-5"><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="بحث بالاسم أو البريد"></div>
                        <div class="col-md-3">
                            <select name="tenant_id" class="form-control">
                                <option value="">— كل المدارس —</option>
                                @foreach($schools as $id => $nm)<option value="{{ $id }}" @selected(request('tenant_id')==$id)>{{ $nm }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="role" class="form-control">
                                <option value="">— كل الأدوار —</option>
                                @foreach($roles as $r=>$lbl)<option value="{{ $r }}" @selected(request('role')==$r)>{{ $lbl }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-2"><button class="btn btn-primary btn-block"><i class="fa fa-filter"></i> تصفية</button></div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center">
                        <thead class="thead-light">
                            <tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>المدرسة</th><th>الحالة</th><th>الإجراءات</th></tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td>{{ $u->name }}</td>
                                    <td>{{ $u->email }}</td>
                                    <td>
                                        @if($u->role==='super_admin')<span class="badge badge-danger">مدير عام</span>
                                        @else<span class="badge badge-primary">مدير مدرسة</span>@endif
                                    </td>
                                    <td>{{ optional($u->tenant)->name ?? '— (كل المدارس) —' }}</td>
                                    <td>
                                        @if($u->is_active)<span class="badge badge-success">مفعّل</span>
                                        @else<span class="badge badge-secondary">متوقف</span>@endif
                                    </td>
                                    <td>
                                        <a href="{{ route('users.edit', $u) }}" class="btn btn-warning btn-sm" title="تعديل"><i class="fa fa-edit"></i></a>
                                        <form action="{{ route('users.toggle', $u) }}" method="POST" style="display:inline">@csrf<button class="btn btn-{{ $u->is_active?'secondary':'success' }} btn-sm" title="{{ $u->is_active?'إيقاف':'تفعيل' }}"><i class="fa fa-power-off"></i></button></form>
                                        <form action="{{ route('users.destroy', $u) }}" method="POST" style="display:inline" onsubmit="return confirm('حذف هذا الحساب نهائياً؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" title="حذف"><i class="fa fa-trash"></i></button></form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
