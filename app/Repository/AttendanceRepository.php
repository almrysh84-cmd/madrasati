<?php


namespace App\Repository;


use App\Models\Attendance;
use App\Models\Grade;
use App\Models\My_Parent;
use App\Models\Student;
use App\Models\Teacher;
use App\Notifications\AttendanceNotification;

class AttendanceRepository implements AttendanceRepositoryInterface
{

    public function index()
    {
        // Eager-load المرحلة→القسم→الصف لتفادي N+1 (كان 29 استعلام → 3).
        $Grades = Grade::with(['Section.My_classs'])->get();
        $list_Grades = $Grades;               // نفس البيانات — لا لاستعلام مكرر.
        $teachers = Teacher::all();
        return view('pages.Attendance.Sections', compact('Grades', 'list_Grades', 'teachers'));
    }

    public function show($id)
    {
        $students = Student::with('attendance')->where('section_id', $id)->get();
        $section_id = $id;
        return view('pages.Attendance.index', compact('students', 'section_id'));
    }

    public function store($request)
    {
        try {

            $currentDate = date('Y-m-d');

            foreach ($request->attendences as $studentid => $attendence) {

                if ($attendence == 'presence') {
                    $attendence_status = true;
                } else if ($attendence == 'absent') {
                    $attendence_status = false;
                }

                Attendance::create([
                    'student_id' => $studentid,
                    'grade_id' => $request->grade_id,
                    'classroom_id' => $request->classroom_id,
                    'section_id' => $request->section_id,
                    'teacher_id' => auth()->user()->id,
                    'attendence_date' => $currentDate,
                    'attendence_status' => $attendence_status
                ]);

                // ===== إرسال إشعار لولي الأمر =====
                $student = Student::with('myparent')->find($studentid);
                if ($student && $student->myparent) {
                    $student->myparent->notify(new AttendanceNotification(
                        $student->getTranslation('name', 'ar'),
                        $attendence_status ? 1 : 0,
                        $currentDate
                    ));
                }
            }

            toastr()->success(trans('messages.success'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function update($request)
    {
        try {
            $data = $request->validate([
                'id'                => 'required|integer|exists:attendances,id',
                'attendence_status' => 'required|boolean',
                'attendence_date'   => 'nullable|date',
            ]);
            $rec = Attendance::findOrFail($data['id']);
            $rec->update([
                'attendence_status' => $data['attendence_status'],
                'attendence_date'   => $data['attendence_date'] ?? $rec->attendence_date,
            ]);
            toastr()->success(trans('messages.Update'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy($request)
    {
        try {
            $id = $request instanceof \Illuminate\Http\Request ? $request->id : $request;
            $rec = Attendance::findOrFail($id);
            $rec->delete();
            toastr()->success(trans('messages.delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
