<?php

namespace App\Http\Controllers\Teachers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Degree;
use App\Models\Grade;
use App\Models\Question;
use App\Models\Quizze;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Notifications\QuizPublishedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizzController extends Controller
{


    public function index()
    {
        // Eager-load relations to avoid N+1 queries — الأحدث أولاً
        $quizzes = Quizze::with(['subject', 'grade', 'classroom', 'section'])
            ->where('teacher_id', auth()->user()->id)
            ->orderBy('id', 'desc')
            ->get();
        return view('pages.Teachers.dashboard.Quizzes.index', compact('quizzes'));
    }


    public function create()
    {
        $data['subjects'] = Subject::where('teacher_id', auth()->user()->id)->get();
        [$data['grades'], $data['allowedClassroomIds'], $data['allowedSectionIds']] = $this->teacherScope();
        return view('pages.Teachers.dashboard.Quizzes.create', $data);
    }


    public function store(Request $request)
    {
        // تحقق أساسي: المرحلة+الصف إلزاميان (القسم اختياري — الاكتشاف صفّي الآن)
        $request->validate([
            'Name_ar'      => 'required|string|max:255',
            'Name_en'      => 'nullable|string|max:255',
            'subject_id'   => 'required|integer',
            'exam_type'    => 'nullable|in:monthly,compensatory,activities',
            'Grade_id'     => 'required|integer',
            'Classroom_id' => 'required|integer',
            'section_id'   => 'nullable|integer',
            'question_time_seconds' => 'nullable|integer|min:5|max:600',
        ], [
            'Name_ar.required'      => 'اسم الاختبار بالعربية مطلوب',
            'Grade_id.required'     => 'المرحلة الدراسية مطلوبة',
            'Classroom_id.required' => 'الصف مطلوب',
            'question_time_seconds.min' => 'مدة السؤال لا تقل عن 5 ثوانٍ',
            'question_time_seconds.max' => 'مدة السؤال لا تزيد عن 600 ثانية',
        ]);

        try {
            // لا يستهدف المعلم إلا صفه (ضمان وصول الاختبار لطلابه)
            $this->assertClassroomIsMine($request->Classroom_id);
            if ($request->filled('section_id')) {
                $this->assertSectionIsMine($request->section_id);
            }

            $quizzes = new Quizze();
            $quizzes->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizzes->subject_id = $request->subject_id;
            $quizzes->grade_id = $request->Grade_id;
            $quizzes->classroom_id = $request->Classroom_id;
            $quizzes->section_id = $request->section_id;
            $quizzes->teacher_id = auth()->user()->id;
            $quizzes->exam_type = $request->exam_type ?? 'monthly';
            $quizzes->question_time_seconds = $request->filled('question_time_seconds')
                ? (int) $request->question_time_seconds : null;
            $quizzes->save();

            // ===== إشعار الطلاب في الصف المعني (نموذج صفّي) =====
            try {
                $students = Student::where('Grade_id', $quizzes->grade_id)
                    ->where('Classroom_id', $quizzes->classroom_id)
                    ->get();
                $subjectName = $quizzes->subject ? $quizzes->subject->getTranslation('name', 'ar') : null;
                $gradeName = $quizzes->grade ? $quizzes->grade->getTranslation('Name', 'ar') : null;
                foreach ($students as $student) {
                    $student->notify(new QuizPublishedNotification(
                        $request->Name_ar,
                        $subjectName,
                        $gradeName
                    ));
                }
            } catch (\Exception $notifyEx) {
                \Illuminate\Support\Facades\Log::warning('Failed to send quiz notification: ' . $notifyEx->getMessage());
            }

            toastr()->success(trans('messages.success'));
            return redirect()->route('quizzes.index');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()])->withInput();
        }
    }


    public function edit($id)
    {
        $quizz = Quizze::findorFail($id);
        // P0-5 fix: IDOR — verify ownership
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا الاختبار');
        }
        $data['subjects'] = Subject::where('teacher_id', auth()->user()->id)->get();
        [$data['grades'], $data['allowedClassroomIds'], $data['allowedSectionIds']] = $this->teacherScope();
        return view('pages.Teachers.dashboard.Quizzes.edit', $data, compact('quizz'));
    }

    public function show($id)
    {
        $quizz = Quizze::findorFail($id);
        // P0-5 fix: IDOR — verify ownership
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا الاختبار');
        }
        $questions = Question::where('quizze_id', $id)->get();
        return view('pages.Teachers.dashboard.Questions.index', compact('questions', 'quizz'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'Name_ar'      => 'required|string|max:255',
            'Name_en'      => 'nullable|string|max:255',
            'subject_id'   => 'required|integer',
            'Grade_id'     => 'required|integer',
            'Classroom_id' => 'required|integer',
            'section_id'   => 'nullable|integer',
            'question_time_seconds' => 'nullable|integer|min:5|max:600',
        ], [
            'Name_ar.required'      => 'اسم الاختبار بالعربية مطلوب',
            'Grade_id.required'     => 'المرحلة الدراسية مطلوبة',
            'Classroom_id.required' => 'الصف مطلوب',
            'question_time_seconds.min' => 'مدة السؤال لا تقل عن 5 ثوانٍ',
            'question_time_seconds.max' => 'مدة السؤال لا تزيد عن 600 ثانية',
        ]);

        try {
            $quizz = Quizze::findorFail($request->id);
            // P0-5 fix: IDOR — verify ownership before update
            if ($quizz->teacher_id !== auth()->user()->id) {
                abort(403, 'غير مصرح لك بتعديل هذا الاختبار');
            }
            $this->assertClassroomIsMine($request->Classroom_id);
            if ($request->filled('section_id')) {
                $this->assertSectionIsMine($request->section_id);
            }
            $quizz->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizz->subject_id = $request->subject_id;
            $quizz->grade_id = $request->Grade_id;
            $quizz->classroom_id = $request->Classroom_id;
            $quizz->section_id = $request->section_id;
            $quizz->question_time_seconds = $request->filled('question_time_seconds')
                ? (int) $request->question_time_seconds : null;
            // P0-5 fix: do NOT overwrite teacher_id — keep the original owner
            $quizz->save();
            toastr()->success(trans('messages.Update'));
            return redirect()->route('quizzes.index');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()])->withInput();
        }
    }


    public function destroy($id)
    {
        try {
            $quizz = Quizze::findorFail($id);
            // P0-5 fix: IDOR — verify ownership before delete
            if ($quizz->teacher_id !== auth()->user()->id) {
                abort(403, 'غير مصرح لك بحذف هذا الاختبار');
            }
            $quizz->delete();
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function student_quizze($quizze_id)
    {
        $quizz = Quizze::findorFail($quizze_id);
        // ملكية: لا يرى المعلم نتائج إلا اختباراته
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بالوصول إلى نتائج هذا الاختبار');
        }
        $degrees = Degree::with('student')->where('quizze_id', $quizze_id)->get();
        return view('pages.Teachers.dashboard.Quizzes.student_quizze', compact('degrees'));
    }

    public function repeat_quizze(Request $request)
    {
        $request->validate([
            'student_id' => 'required|integer',
            'quizze_id'  => 'required|integer',
        ]);
        $quizz = Quizze::findorFail($request->quizze_id);
        // ملكية: لا يفتح المعلم الاختبار إلا لطلابه ضمن اختباراته
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بفتح هذا الاختبار');
        }
        Degree::where('student_id', $request->student_id)->where('quizze_id', $request->quizze_id)->delete();
        toastr()->success('تم فتح الاختبار مرة اخرى للطالب');
        return redirect()->back();
    }

    /**
     * نطاق المعلم من الخدمة الموحّدة (TeacherScopeService): صفوف المواد +
     * أقسام teacher_section. يكفي أن يكون للمعلم مادة في صف لتظهر أقسامه هنا.
     */
    private function teacherScope(): array
    {
        $scope = app(\App\Services\TeacherScopeService::class);
        $teacherId = auth()->user()->id;
        $sections = $scope->sections($teacherId);
        $grades = Grade::whereIn('id', $sections->pluck('Grade_id')->unique())->get();
        $allowedClassroomIds = $sections->pluck('Class_id')->unique()->values()->all();
        $allowedSectionIds = $sections->pluck('id')->all();
        return [$grades, $allowedClassroomIds, $allowedSectionIds];
    }

    /**
     * تحقق أن القسم يقع ضمن صفوف المعلم (صف له فيه مادة أو قسم مُسند يدوياً).
     */
    private function assertSectionIsMine($sectionId): void
    {
        $scope = app(\App\Services\TeacherScopeService::class);
        if (!$scope->ownsSection(auth()->user()->id, (int) $sectionId)) {
            abort(403, 'هذا القسم خارج صفوفك. اختر أحد أقسامك.');
        }
    }

    /**
     * تحقق أن الصف من صفوف المعلم (له فيه مادة أو قسم مُسند).
     */
    private function assertClassroomIsMine($classroomId): void
    {
        $scope = app(\App\Services\TeacherScopeService::class);
        if (!$scope->ownsClassroom(auth()->user()->id, (int) $classroomId)) {
            abort(403, 'هذا الصف خارج نطاقك. اختر أحد صفوفك.');
        }
    }
}
