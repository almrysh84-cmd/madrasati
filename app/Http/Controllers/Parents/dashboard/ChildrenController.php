<?php

namespace App\Http\Controllers\Parents\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Degree;
use App\Models\Fee_invoice;
use App\Models\My_Parent;
use App\Models\ReceiptStudent;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ChildrenController extends Controller
{
    public function index()
    {

        $students = Student::where('parent_id', auth()->user()->id)->get();
        return view('pages.parents.children.index', compact('students'));
    }

    public function results($id)
    {

        $student = Student::findorFail($id);

        if ($student->parent_id !== auth()->user()->id) {
            toastr()->error('يوجد خطا في كود الطالب');
            return redirect()->route('sons.index');
        }

        // ضبط نطاق المستأجر وفق طالب الولي ليظهر تقديره أياً كان سياق الجلسة.
        $tenant = app(\App\Services\TenantContext::class);
        if (method_exists($tenant, 'set') && $student->tenant_id) {
            $tenant->set($student->tenant_id);
        }

        // نتائج الاختبارات (degrees)
        $degrees = Degree::where('student_id', $id)->with(['quizze.subject'])->get();

        // تقديرات الواجبات المسلَّمة (HomeworkSubmission)
        $submissions = \App\Models\HomeworkSubmission::where('student_id', $id)
            ->with(['homework.subject'])
            ->orderByDesc('submitted_at')
            ->get();

        return view('pages.parents.degrees.index', compact('degrees', 'submissions', 'student'));
    }

    /**
     * الملف الأكاديمي الموحد للطفل — صفحة واحدة تجمع:
     * الانتماء الحالي + السجل الأكاديمي الزمني + ملخص الحضور + ملخص الدرجات + مؤشرات المتابعة.
     *
     * عزل الصلاحيات: لا يُعرض الملف إلا لولي الأمر المسجَّل كأب للطالب.
     */
    public function academicProfile($id)
    {
        $student = Student::findOrFail($id);

        // منع وصول ولي الأمر إلى ملفات أبناء الآخرين
        if ($student->parent_id !== auth()->user()->id) {
            toastr()->error('لا تملك صلاحية عرض هذا الملف');
            return redirect()->route('sons.index');
        }

        // ضبط نطاق المستأجر وفق طالب الولي
        $tenant = app(\App\Services\TenantContext::class);
        if (method_exists($tenant, 'set') && $student->tenant_id) {
            $tenant->set($student->tenant_id);
        }

        $profile = app(\App\Services\StudentProfileService::class)->profile($student);

        return view('pages.parents.children.profile', compact('student', 'profile'));
    }

    /**
     * نموذج تقديم مبرر الغياب لسجل حضور محدد.
     * يتحقق أن السجل يعود لأحد أبناء ولي الأمر قبل العرض.
     */
    public function excuseForm($attendanceId)
    {
        $attendance = Attendance::with('students')->findOrFail($attendanceId);
        $student = $attendance->students;

        if (!$student || $student->parent_id !== auth()->user()->id) {
            toastr()->error('لا تملك صلاحية الوصول إلى هذا السجل');
            return redirect()->route('sons.attendances');
        }

        // ضبط نطاق المستأجر وفق الطالب
        $tenant = app(\App\Services\TenantContext::class);
        if (method_exists($tenant, 'set') && $student->tenant_id) {
            $tenant->set($student->tenant_id);
        }

        return view('pages.parents.children.excuse', compact('attendance', 'student'));
    }

    /**
     * حفظ مبرر الغياب — يضع السجل في حالة pending بانتظار مراجعة الإدارة.
     */
    public function excuseStore(Request $request, $attendanceId)
    {
        $request->validate(['excuse_reason' => 'required|string|max:500']);

        $attendance = Attendance::with('students')->findOrFail($attendanceId);
        $student = $attendance->students;

        if (!$student || $student->parent_id !== auth()->user()->id) {
            toastr()->error('لا تملك صلاحية التعديل على هذا السجل');
            return redirect()->route('sons.attendances');
        }

        $attendance->update([
            'excuse_reason' => $request->excuse_reason,
            'excuse_status' => 'pending',
        ]);

        toastr()->success('تم تقديم المبرر — سيتم مراجعته من الإدارة');
        return redirect()->route('sons.attendances');
    }


    public function attendances()
    {
        $students = Student::where('parent_id', auth()->user()->id)->get();
        return view('pages.parents.Attendance.index', compact('students'));
    }

    /**
     * واجبات الأبناء — منطق صفّي (تطابق صف+فصل) كصفحة الطالب تماماً.
     */
    public function homework()
    {
        $students = Student::with(['grade', 'classroom', 'section'])
            ->where('parent_id', auth()->user()->id)->get();

        $homeworkByStudent = [];
        foreach ($students as $student) {
            $homeworkByStudent[$student->id] = \App\Models\Homework::with(['subject', 'teacher'])
                ->where('grade_id', $student->Grade_id)
                ->where('classroom_id', $student->Classroom_id)
                ->orderBy('due_date', 'asc')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('pages.parents.homework', compact('students', 'homeworkByStudent'));
    }

    /**
     * اختبارات الأبناء — منطق صفّي (تطابق صف+فصل) كصفحة الطالب تماماً.
     */
    public function quizzes()
    {
        $students = Student::with(['grade', 'classroom', 'section'])
            ->where('parent_id', auth()->user()->id)->get();

        $quizzesByStudent = [];
        foreach ($students as $student) {
            $quizzesByStudent[$student->id] = \App\Models\Quizze::with(['subject', 'teacher'])
                ->where('grade_id', $student->Grade_id)
                ->where('classroom_id', $student->Classroom_id)
                ->orderBy('id', 'desc')
                ->get();
        }

        return view('pages.parents.quizzes', compact('students', 'quizzesByStudent'));
    }

    public function attendanceSearch(Request $request)
    {
        $request->validate([
            'from' => 'required|date|date_format:Y-m-d',
            'to' => 'required|date|date_format:Y-m-d|after_or_equal:from'
        ], [
            'to.after_or_equal' => 'تاريخ النهاية لابد ان اكبر من تاريخ البداية او يساويه',
            'from.date_format' => 'صيغة التاريخ يجب ان تكون yyyy-mm-dd',
            'to.date_format' => 'صيغة التاريخ يجب ان تكون yyyy-mm-dd',
        ]);

        // P0-4 fix: IDOR — restrict query to the parent's own children only
        $my_children_ids = Student::where('parent_id', auth()->user()->id)->pluck('id');

        $students = Student::where('parent_id', auth()->user()->id)->get();

        if ($request->student_id == 0) {
            // All my children only — NOT all students in the school
            $Students = Attendance::whereBetween('attendence_date', [$request->from, $request->to])
                ->whereIn('student_id', $my_children_ids)
                ->get();
        } else {
            // Verify the requested student_id belongs to this parent
            if (!$my_children_ids->contains((int)$request->student_id)) {
                toastr()->error('يوجد خطأ في كود الطالب');
                return redirect()->route('sons.attendance');
            }
            $Students = Attendance::whereBetween('attendence_date', [$request->from, $request->to])
                ->where('student_id', $request->student_id)
                ->get();
        }

        return view('pages.parents.Attendance.index', compact('Students', 'students'));
    }

    public function fees(){
        $students_ids = Student::where('parent_id', auth()->user()->id)->pluck('id');
        $Fee_invoices = Fee_invoice::whereIn('student_id',$students_ids)->get();
        return view('pages.parents.fees.index', compact('Fee_invoices'));

    }

    public function receiptStudent($id){

        $student = Student::findorFail($id);
        if ($student->parent_id !== auth()->user()->id) {
            toastr()->error('يوجد خطا في كود الطالب');
            return redirect()->route('sons.fees');
        }

        $receipt_students = ReceiptStudent::where('student_id',$id)->get();

        if ($receipt_students->isEmpty()) {
            toastr()->error('لا توجد مدفوعات لهذا الطالب');
            return redirect()->route('sons.fees');
        }
        return view('pages.parents.Receipt.index', compact('receipt_students'));

    }


    public function profile()
    {
        $information = My_Parent::findorFail(auth()->user()->id);
        return view('pages.parents.profile', compact('information'));
    }

    public function update(Request $request, $id)
    {
        // P0-3 fix: IDOR — ignore $id from URL and use the authenticated parent only
        $information = My_Parent::findOrFail(auth()->user()->id);

        $information->Name_Father = ['en' => $request->Name_en, 'ar' => $request->Name_ar];

        // P0-8 fix: only update password when a non-empty value is provided
        if (!empty($request->password)) {
            $information->password = Hash::make($request->password);
        }

        $information->save();

        toastr()->success(trans('messages.Update'));
        return redirect()->back();
    }


}
