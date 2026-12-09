<?php

namespace App\Http\Controllers\Students\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Library;
use App\Models\online_class;
use App\Models\Quizze;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Degree;
use App\Models\Attendance;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentSubjectsController extends Controller
{
    /**
     * عرض قائمة المواد الدراسية — يختار الطالب الترم أولاً
     */
    public function index(Request $request)
    {
        $student = auth()->user();
        $term = $request->get('term', 1); // افتراضي: الترم الأول
        $q = trim((string) $request->get('q', ''));

        // جلب المواد المرتبطة بصف الطالب + الترم المحدد (eager-load العلاقات)
        $subjects = Subject::with(['teacher', 'grade', 'classroom'])
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('term', $term)
            ->orderBy('id')
            ->get();

        // بحث نصي بسيط (الاسم مخزّن varchar JSON، لذا نُفلتر في PHP)
        if ($q !== '') {
            $subjects = $subjects->filter(function ($s) use ($q) {
                $name = $s->getTranslation('name', 'ar');
                return mb_stripos($name, $q) !== false
                    || ($s->teacher && mb_stripos($s->teacher->getTranslation('name', 'ar'), $q) !== false);
            })->values();
        }

        // إحصائيات مجمّعة (3 استعلامات إجمالية بدلاً من 3 لكل مادة — يُلغي N+1)
        $subjectIds = $subjects->pluck('id');

        $homeworkCounts = Homework::whereIn('subject_id', $subjectIds)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('section_id', $student->section_id)
            ->selectRaw('subject_id, COUNT(*) as cnt')
            ->groupBy('subject_id')
            ->pluck('cnt', 'subject_id');

        $quizCounts = Quizze::whereIn('subject_id', $subjectIds)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('section_id', $student->section_id)
            ->selectRaw('subject_id, COUNT(*) as cnt')
            ->groupBy('subject_id')
            ->pluck('cnt', 'subject_id');

        // درجات الطالب مع تحميل علاقة الاختبار مرة واحدة (eager-load)
        $degrees = Degree::with('quizze')
            ->where('student_id', $student->id)
            ->whereHas('quizze', fn($q) => $q->whereIn('subject_id', $subjectIds))
            ->get();
        $degreesBySubject = $degrees->groupBy(fn($d) => $d->quizze->subject_id ?? null);

        foreach ($subjects as $subject) {
            $subject->homeworks_count = $homeworkCounts->get($subject->id, 0);
            $subject->quizzes_count = $quizCounts->get($subject->id, 0);
            $subjDegrees = $degreesBySubject->get($subject->id, collect());
            $subject->total_score = $subjDegrees->sum('score');
            $subject->exams_taken = $subjDegrees->count();
        }

        return view('pages.Students.dashboard.subjects_index', compact('subjects', 'term', 'q'));
    }

    /**
     * عرض تفاصيل مادة محددة
     */
    public function show($subjectId)
    {
        $student = auth()->user();

        $subject = Subject::with(['teacher', 'grade', 'classroom'])
            ->where('id', $subjectId)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->first();

        if (!$subject) {
            // Fallback: try without classroom filter (some subjects may span classrooms)
            $subject = Subject::with(['teacher', 'grade', 'classroom'])->find($subjectId);
        }

        if (!$subject) {
            return redirect()->route('student.subjects.index')->with('error', 'المادة غير موجودة');
        }

        $homeworks = Homework::with(['teacher'])
            ->where('subject_id', $subjectId)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('section_id', $student->section_id)
            ->orderBy('due_date', 'desc')
            ->get();

        $quizzes = Quizze::where('subject_id', $subjectId)
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->where('section_id', $student->section_id)
            ->orderBy('id', 'desc')
            ->get();

        $degrees = Degree::where('student_id', $student->id)
            ->whereHas('quizze', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            })
            ->with('quizze')
            ->orderBy('id', 'desc')
            ->get();

        $attendanceRecords = Attendance::where('student_id', $student->id)
            ->where('subject_id', $subjectId)
            ->orderBy('attendence_date', 'desc')
            ->take(20)
            ->get();
        $presentCount = $attendanceRecords->where('attendence_status', 1)->count();
        $absentCount = $attendanceRecords->where('attendence_status', 0)->count();

        // الدروس (الحصص الإلكترونية) + الملفات لمستوى الصف (لا يوجد subject_id في الجدولين)
        $lessons = online_class::where('Grade_id', $student->Grade_id)
            ->where('Classroom_id', $student->Classroom_id)
            ->orderBy('start_at', 'desc')->take(15)->get();
        $files = Library::where('Grade_id', $student->Grade_id)
            ->where('Classroom_id', $student->Classroom_id)
            ->orderByDesc('id')->take(20)->get();

        return view('pages.Students.dashboard.subjects_show', compact(
            'subject', 'homeworks', 'quizzes', 'degrees',
            'attendanceRecords', 'presentCount', 'absentCount',
            'lessons', 'files'
        ));
    }

    /**
     * عرض محادثة الطالب مع معلم مادة محددة
     */
    public function messages($subjectId)
    {
        $student = auth()->user();
        $subject = Subject::with('teacher')->findOrFail($subjectId);

        if (!$subject->teacher) {
            return redirect()->back()->with('error', 'لا يوجد معلم مرتبط بهذه المادة');
        }

        $teacher = $subject->teacher;

        $messages = \App\Models\Message::where(function ($q) use ($student, $teacher) {
            $q->where('sender_type', 'student')->where('sender_id', $student->id)
              ->where('receiver_type', 'teacher')->where('receiver_id', $teacher->id);
        })->orWhere(function ($q) use ($student, $teacher) {
            $q->where('sender_type', 'teacher')->where('sender_id', $teacher->id)
              ->where('receiver_type', 'student')->where('receiver_id', $student->id);
        })->orderBy('created_at', 'asc')->get();

        \App\Models\Message::where('sender_type', 'teacher')
            ->where('sender_id', $teacher->id)
            ->where('receiver_type', 'student')
            ->where('receiver_id', $student->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('pages.Students.dashboard.subject_messages', compact('subject', 'teacher', 'messages'));
    }

    /**
     * إرسال رسالة لمعلم المادة
     */
    public function sendMessage(Request $request, $subjectId)
    {
        $request->validate([
            'body' => 'required|string|max:2000',
        ], [
            'body.required' => 'يرجى كتابة نص الرسالة',
        ]);

        $student = auth()->user();
        $subject = Subject::with('teacher')->findOrFail($subjectId);

        if (!$subject->teacher) {
            return redirect()->back()->withErrors(['error' => 'لا يوجد معلم مرتبط بهذه المادة']);
        }

        $teacher = $subject->teacher;

        \App\Models\Message::create([
            'sender_type'   => 'student',
            'sender_id'     => $student->id,
            'receiver_type' => 'teacher',
            'receiver_id'   => $teacher->id,
            'student_id'    => $student->id,
            'body'          => $request->body,
        ]);

        $studentName = $student->getTranslation('name', 'ar');
        $subjectName = $subject->getTranslation('name', 'ar');
        $conversationUrl = route('teacher.student_messages.show', ['studentId' => $student->id]);

        $teacher->notify(new \App\Notifications\NewStudentMessageNotification(
            $studentName,
            $subjectName,
            $request->body,
            $conversationUrl
        ));

        toastr()->success('تم إرسال رسالتك للمعلم');
        return redirect()->back();
    }
}
