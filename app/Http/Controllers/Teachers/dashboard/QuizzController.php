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
        // Eager-load relations to avoid N+1 queries
        $quizzes = Quizze::with(['subject', 'grade', 'classroom', 'section'])
            ->where('teacher_id', auth()->user()->id)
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
        // تحقق أساسي: بدون المرحلة/الفصل/القسم يصبح الاختبار غير مرئي لأي طالب
        $request->validate([
            'Name_ar'      => 'required|string|max:255',
            'Name_en'      => 'nullable|string|max:255',
            'subject_id'   => 'required|integer',
            'exam_type'    => 'nullable|in:monthly,compensatory,activities',
            'Grade_id'     => 'required|integer',
            'Classroom_id' => 'required|integer',
            'section_id'   => 'required|integer',
        ], [
            'Name_ar.required'      => 'اسم الاختبار بالعربية مطلوب',
            'Grade_id.required'     => 'المرحلة الدراسية مطلوبة',
            'Classroom_id.required' => 'الصف مطلوب',
            'section_id.required'   => 'القسم مطلوب',
        ]);

        try {
            // لا يستهدف المعلم إلا قسماً مُسنداً إليه (ضمان وصول الاختبار لطلابه)
            $this->assertSectionIsMine($request->section_id);

            $quizzes = new Quizze();
            $quizzes->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizzes->subject_id = $request->subject_id;
            $quizzes->grade_id = $request->Grade_id;
            $quizzes->classroom_id = $request->Classroom_id;
            $quizzes->section_id = $request->section_id;
            $quizzes->teacher_id = auth()->user()->id;
            $quizzes->exam_type = $request->exam_type ?? 'monthly';
            $quizzes->save();

            // ===== إشعار الطلاب في القسم المعني (كما في واجهة الإدارة) =====
            try {
                $students = Student::where('Grade_id', $quizzes->grade_id)
                    ->where('Classroom_id', $quizzes->classroom_id)
                    ->where('section_id', $quizzes->section_id)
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
            'section_id'   => 'required|integer',
        ], [
            'Name_ar.required'      => 'اسم الاختبار بالعربية مطلوب',
            'Grade_id.required'     => 'المرحلة الدراسية مطلوبة',
            'Classroom_id.required' => 'الصف مطلوب',
            'section_id.required'   => 'القسم مطلوب',
        ]);

        try {
            $quizz = Quizze::findorFail($request->id);
            // P0-5 fix: IDOR — verify ownership before update
            if ($quizz->teacher_id !== auth()->user()->id) {
                abort(403, 'غير مصرح لك بتعديل هذا الاختبار');
            }
            $this->assertSectionIsMine($request->section_id);
            $quizz->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizz->subject_id = $request->subject_id;
            $quizz->grade_id = $request->Grade_id;
            $quizz->classroom_id = $request->Classroom_id;
            $quizz->section_id = $request->section_id;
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
     * نطاق المعلم: المراحل/الصفوف/الأقسام المُسندة إليه عبر teacher_section
     * (كما في HomeworkRepository) — كي لا يستهدف قسماً لا يُدرّسه فيختفي
     * الاختبار عن طلابه.
     */
    private function teacherScope(): array
    {
        $ctxId = app(\App\Services\TenantContext::class)->id();
        $sectionIds = DB::table('teacher_section')
            ->where('teacher_id', auth()->user()->id)
            ->where(function ($q) use ($ctxId) {
                $q->where('tenant_id', $ctxId)->orWhereNull('tenant_id');
            })
            ->pluck('section_id');

        $sections = Section::with(['grade', 'classroom'])->whereIn('id', $sectionIds)->get();
        $grades = Grade::whereIn('id', $sections->pluck('Grade_id')->unique())->get();
        $allowedClassroomIds = $sections->pluck('Class_id')->unique()->values()->all();
        $allowedSectionIds = $sections->pluck('id')->all();
        return [$grades, $allowedClassroomIds, $allowedSectionIds];
    }

    /**
     * تحقق أن القسم المطلوب مُسند لهذا المعلم (حماية من استهداف أقسام غيره)
     */
    private function assertSectionIsMine($sectionId): void
    {
        $ctxId = app(\App\Services\TenantContext::class)->id();
        $ok = DB::table('teacher_section')
            ->where('teacher_id', auth()->user()->id)
            ->where('section_id', $sectionId)
            ->where(function ($q) use ($ctxId) {
                $q->where('tenant_id', $ctxId)->orWhereNull('tenant_id');
            })
            ->exists();
        if (!$ok) {
            abort(403, 'هذا القسم غير مُسند إليك. اختر أحد أقسامك.');
        }
    }
}
