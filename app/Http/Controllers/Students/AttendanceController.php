<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Repository\AttendanceRepositoryInterface;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{

    protected $Attendance;

    public function __construct(AttendanceRepositoryInterface $Attendance)
    {
        $this->Attendance = $Attendance;
    }


    public function index()
    {
        return $this->Attendance->index();
    }



    public function store(Request $request)
    {
        return $this->Attendance->store($request);
    }


    public function show($id)
    {
        return $this->Attendance->show($id);
    }

    public function edit($id)
    {
        // إرجاع سجل الحضور JSON لأي تعديل عبر AJAX (Modal) — لا توجد صفحة edit مستقلة.
        $rec = \App\Models\Attendance::findOrFail($id);
        return response()->json($rec);
    }


    public function update(Request $request, $id)
    {
        $request->merge(['id' => $id]);
        return $this->Attendance->update($request);
    }


    public function destroy($id)
    {
        request()->merge(['id' => $id]);
        return $this->Attendance->destroy(request());
    }
}
