<?php

namespace App\Http\Controllers\Teachers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\My_Parent;
use App\Models\Student;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherMessagesController extends Controller
{
    /**
     * عرض قائمة المحادثات (كل أولياء الأمور الذين راسلوا هذا المعلم)
     */
    public function index()
    {
        $teacherId = auth()->user()->id;

        // كل أولياء الأمور الذين راسلهم المعلم (receiver_id) أو راسلوه (sender_id).
        // Message الآن يستخدم BelongsToTenant فالاستعلام مفلتر بالمدرسة تلقائياً.
        $sentToParents = Message::where('sender_type', 'teacher')
            ->where('sender_id', $teacherId)
            ->where('receiver_type', 'parent')
            ->pluck('receiver_id');
        $receivedFromParents = Message::where('sender_type', 'parent')
            ->where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->pluck('sender_id');
        $parentIds = $sentToParents->merge($receivedFromParents)->unique();

        $parents = My_Parent::whereIn('id', $parentIds)->get();

        // عدد الرسائل غير المقروءة من كل ولي أمر
        $unreadCounts = Message::where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->whereNull('read_at')
            ->select('sender_id', DB::raw('count(*) as cnt'))
            ->groupBy('sender_id')
            ->pluck('cnt', 'sender_id');

        return view('pages.Teachers.dashboard.messages.index', compact('parents', 'unreadCounts'));
    }

    /**
     * عرض محادثة مع ولي أمر محدد
     */
    public function show($parentId)
    {
        $teacherId = auth()->user()->id;
        $parent = My_Parent::findOrFail($parentId);

        $messages = Message::where(function ($outer) use ($parentId, $teacherId) {
            $outer->where(function ($q) use ($parentId, $teacherId) {
                $q->where('sender_type', 'parent')->where('sender_id', $parentId)
                  ->where('receiver_type', 'teacher')->where('receiver_id', $teacherId);
            })->orWhere(function ($q) use ($parentId, $teacherId) {
                $q->where('sender_type', 'teacher')->where('sender_id', $teacherId)
                  ->where('receiver_type', 'parent')->where('receiver_id', $parentId);
            });
        })->orderBy('created_at', 'asc')->get();

        // تحديد رسائل ولي الأمر كمقروءة
        Message::where('sender_type', 'parent')
            ->where('sender_id', $parentId)
            ->where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('pages.Teachers.dashboard.messages.show', compact('parent', 'messages'));
    }

    /**
     * إرسال رد على رسالة ولي أمر
     */
    public function store(Request $request, $parentId)
    {
        $request->validate([
            'body' => 'required|string|max:2000',
        ], [
            'body.required' => 'يرجى كتابة نص الرسالة',
        ]);

        $teacherId = auth()->user()->id;
        $parent = My_Parent::findOrFail($parentId);

        $message = Message::create([
            'sender_type'   => 'teacher',
            'sender_id'     => $teacherId,
            'receiver_type' => 'parent',
            'receiver_id'   => $parentId,
            'student_id'    => null,
            'body'          => $request->body,
        ]);

        // إرسال إشعار لولي الأمر
        $teacherName = auth()->user()->getTranslation('name', 'ar');
        $conversationUrl = '/' . app()->getLocale() . '/parent_messages/' . $teacherId;

        $parent->notify(new NewMessageNotification(
            $teacherName,
            $request->body,
            null,
            $conversationUrl
        ));

        toastr()->success('تم إرسال الرسالة');
        return redirect()->back();
    }

    // ===== مراسلة الطلاب (student ↔ teacher) =====

    /**
     * عرض قائمة الطلاب الذين راسلوا هذا المعلم
     */
    public function studentIndex()
    {
        $teacherId = auth()->user()->id;

        $sentToStudents = Message::where('sender_type', 'teacher')
            ->where('sender_id', $teacherId)
            ->where('receiver_type', 'student')
            ->pluck('receiver_id');
        $receivedFromStudents = Message::where('sender_type', 'student')
            ->where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->pluck('sender_id');
        $studentIds = $sentToStudents->merge($receivedFromStudents)->unique();

        $students = Student::whereIn('id', $studentIds)->get();

        $unreadCounts = Message::where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->where('sender_type', 'student')
            ->whereNull('read_at')
            ->select('sender_id', DB::raw('count(*) as cnt'))
            ->groupBy('sender_id')
            ->pluck('cnt', 'sender_id');

        return view('pages.Teachers.dashboard.messages.students_index', compact('students', 'unreadCounts'));
    }

    /**
     * عرض محادثة مع طالب محدد
     */
    public function studentShow($studentId)
    {
        $teacherId = auth()->user()->id;
        $student = Student::findOrFail($studentId);

        $messages = Message::where(function ($outer) use ($studentId, $teacherId) {
            $outer->where(function ($q) use ($studentId, $teacherId) {
                $q->where('sender_type', 'student')->where('sender_id', $studentId)
                  ->where('receiver_type', 'teacher')->where('receiver_id', $teacherId);
            })->orWhere(function ($q) use ($studentId, $teacherId) {
                $q->where('sender_type', 'teacher')->where('sender_id', $teacherId)
                  ->where('receiver_type', 'student')->where('receiver_id', $studentId);
            });
        })->orderBy('created_at', 'asc')->get();

        // تحديد رسائل الطالب كمقروءة
        Message::where('sender_type', 'student')
            ->where('sender_id', $studentId)
            ->where('receiver_type', 'teacher')
            ->where('receiver_id', $teacherId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('pages.Teachers.dashboard.messages.student_show', compact('student', 'messages'));
    }

    /**
     * إرسال رد على رسالة طالب
     */
    public function studentStore(Request $request, $studentId)
    {
        $request->validate([
            'body' => 'required|string|max:2000',
        ], [
            'body.required' => 'يرجى كتابة نص الرسالة',
        ]);

        $teacherId = auth()->user()->id;
        $student = Student::findOrFail($studentId);

        Message::create([
            'sender_type'   => 'teacher',
            'sender_id'     => $teacherId,
            'receiver_type' => 'student',
            'receiver_id'   => $studentId,
            'student_id'    => $studentId,
            'body'          => $request->body,
        ]);

        // إشعار الطالب برابط المحادثة عبر أول مادة يدرسها هذا المعلم للطالب
        $teacherName = auth()->user()->getTranslation('name', 'ar');
        $subject = \App\Models\Subject::where('teacher_id', $teacherId)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('section_id', $student->section_id)
            ->first();
        $conversationUrl = $subject
            ? '/' . app()->getLocale() . '/student_subjects/' . $subject->id . '/messages'
            : '/' . app()->getLocale() . '/student_subjects';

        $student->notify(new NewMessageNotification(
            $teacherName,
            $request->body,
            null,
            $conversationUrl
        ));

        toastr()->success('تم إرسال الرسالة');
        return redirect()->back();
    }
}
