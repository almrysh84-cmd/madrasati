<?php

namespace App\Repository;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Services\TeacherScopeService;
use Illuminate\Support\Facades\DB;

class StudentGradeRepository implements StudentGradeRepositoryInterface
{

    /**
     * أقسام المعلم — مُشتقّة من TeacherScopeService (صفوف المواد المسندة +
     * أقسام teacher_section) مع تسامح tenant_id (NULL يُقبل). هذا يضمن ظهور
     * الأقسام حتى لو لم تُ populat جدول teacher_section للمدارس الفرعية،
     * طالما للمعلم مادة مسندة في صف. يُستخدم في index/report/search.
     */
    private function teacherSections(): \Illuminate\Support\Collection
    {
        return app(TeacherScopeService::class)->sections((int) auth()->user()->id);
    }

    /** معرّفات أقسام المعلم (نفس المصدر الموحّد). */
    private function teacherSectionIds(): array
    {
        return app(TeacherScopeService::class)->sectionIds((int) auth()->user()->id);
    }

    /**
     * عرض صفحة إدخال التقديرات
     * المواد المتاحة = مواد المعلم فقط
     */
    public function index()
    {
        $subjects = Subject::with(['grade', 'classroom', 'section'])->where('teacher_id', auth()->user()->id)->get();
        $sections = $this->teacherSections();

        return view('pages.Teachers.dashboard.Grades.index', compact('subjects', 'sections'));
    }

    /**
     * جلب الطلاب حسب المادة والقسم المحدد (يُستخدم للعرض في نموذج الإدخال)
     */
    public function getStudents($subject_id, $section_id)
    {
        // التحقق أن المادة تخص المعلم
        $subject = Subject::where('id', $subject_id)
            ->where('teacher_id', auth()->user()->id)
            ->where('tenant_id', app(\App\Services\TenantContext::class)->id())
            ->first();

        if (!$subject) {
            return response()->json(['error' => 'مادة غير مصرح بها'], 403);
        }

        // التحقق أن القسم يقع ضمن صفوف المعلم (مادة له في صفه أو قسم مُسند يدوياً)
        $scope = app(\App\Services\TeacherScopeService::class);
        if (!$scope->ownsSection(auth()->user()->id, (int) $section_id)) {
            return response()->json(['error' => 'قسم غير مصرح به'], 403);
        }

        // طلاب القسم (مع تسامح: إن لم يكن لطلاب القسم section_id مطابق بسبب
        // بيانات مستوردة، نُرجع طلاب الصف الذي يضم القسم)
        $section = \App\Models\Section::find($section_id);
        $students = Student::where('section_id', $section_id)
            ->orWhere(function ($q) use ($section) {
                if ($section) {
                    $q->where('Classroom_id', $section->Class_id)->whereNull('section_id');
                }
            })
            ->get();

        // جلب التقديرات الموجودة مسبقاً لكل طالب
        $students->load(['grade', 'classroom', 'section']);

        $result = [];
        foreach ($students as $student) {
            $grade = StudentGrade::where('student_id', $student->id)
                ->where('subject_id', $subject_id)
                ->latest()
                ->first();
            $result[] = [
                'id' => $student->id,
                'name' => $student->name,
                'score' => $grade ? $grade->score : null,
                'grade_text' => $grade ? $grade->grade_text : null,
                'term' => $grade ? $grade->term : null,
                'note' => $grade ? $grade->note : null,
            ];
        }

        return response()->json([
            'students' => $result,
            'subject' => $subject,
        ]);
    }

    /**
     * حفظ التقديرات
     */
    public function store($request)
    {
        DB::beginTransaction();
        try {
            // التحقق أن المادة تخص المعلم
            $subject = Subject::where('id', $request->subject_id)
                ->where('teacher_id', auth()->user()->id)
            ->where('tenant_id', app(\App\Services\TenantContext::class)->id())
                ->first();

            if (!$subject) {
                toastr()->error('مادة غير مصرح بها');
                return redirect()->back();
            }

            // أقسام المعلم (مصدر موحّد: صفوف المواد + teacher_section)
            $teacherSectionIds = $this->teacherSectionIds();

            $date = date('Y-m-d');
            $evaluationType = $request->evaluation_type ?? 'score';
            $term = $request->term;

            $scope = app(TeacherScopeService::class);
            foreach ($request->student_ids as $studentId) {
                $student = Student::find($studentId);
                if (!$student) {
                    continue;
                }

                // التحقق أن الطالب في قسم/صف يخص المعلم (تسامح: إن لم يكن له
                // section_id نتحقق عبر Classroom_id). يحلّ مشكلة رفض الطلاب في
                // المدارس الفرعية حيث teacher_section غير معبّأ.
                if (!$scope->ownsSection(auth()->user()->id, (int) ($student->section_id ?? 0))) {
                    continue;
                }

                $score = $request->scores[$studentId] ?? null;
                $gradeText = $request->grade_texts[$studentId] ?? null;
                $note = $request->notes[$studentId] ?? null;

                // تخطي إذا لم يُدخل أي قيمة
                if ($score === null && $gradeText === null) {
                    continue;
                }

                // تحويل التقدير النصي إلى درجة رقمية تلقائياً
                if ($evaluationType === 'text' && $gradeText) {
                    $score = $this->textGradeToScore($gradeText);
                }

                StudentGrade::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'subject_id' => $request->subject_id,
                        'term' => $term,
                    ],
                    [
                        'student_id' => $studentId,
                        'subject_id' => $request->subject_id,
                        'teacher_id' => auth()->user()->id,
                        'grade_id' => $student->Grade_id,
                        'classroom_id' => $student->Classroom_id,
                        'section_id' => $student->section_id,
                        'evaluation_type' => $evaluationType,
                        'score' => $score,
                        'grade_text' => $gradeText,
                        'term' => $term,
                        'note' => $note,
                        'date' => $date,
                    ]
                );
            }

            DB::commit();
            toastr()->success('تم حفظ التقديرات بنجاح');
            return redirect()->route('grades.index');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /**
     * تحويل التقدير النصي إلى درجة رقمية
     */
    private function textGradeToScore($gradeText)
    {
        $map = [
            'ممتاز' => 100,
            'جيد جدا' => 85,
            'جيد جداً' => 85,
            'جيد' => 75,
            'مقبول' => 65,
            'ضعيف' => 50,
            'راسب' => 40,
        ];

        return $map[$gradeText] ?? null;
    }

    /**
     * عرض تقرير التقديرات
     */
    public function report()
    {
        $subjects = Subject::with(['grade', 'classroom', 'section'])->where('teacher_id', auth()->user()->id)->get();
        $sections = $this->teacherSections();

        return view('pages.Teachers.dashboard.Grades.report', compact('subjects', 'sections'));
    }

    /**
     * البحث في تقرير التقديرات
     */
    public function search($request)
    {
        $subjects = Subject::with(['grade', 'classroom', 'section'])->where('teacher_id', auth()->user()->id)->get();

        $teacherSectionIds = $this->teacherSectionIds();
        $sections = $this->teacherSections();

        $query = StudentGrade::where('teacher_id', auth()->user()->id);
        // إن كان للمعلم أقسام نُقيّد بها؛ وإلا نُظهر كل تقديراته (تجنّب فرض قائمة
        // فارغة تُخفي كل البيانات في المدارس الفرعية غير المربوطة بـteacher_section).
        if (!empty($teacherSectionIds)) {
            $query->whereIn('section_id', $teacherSectionIds);
        }

        if ($request->subject_id && $request->subject_id != 0) {
            // التحقق أن المادة تخص المعلم
            $subject = Subject::where('id', $request->subject_id)
                ->where('teacher_id', auth()->user()->id)
            ->where('tenant_id', app(\App\Services\TenantContext::class)->id())
                ->first();
            if ($subject) {
                $query->where('subject_id', $request->subject_id);
            }
        }

        if ($request->section_id && $request->section_id != 0) {
            // تسامح: إن لم تُربط الأقسام يدوياً، نسمح بالفلترة على أي قسم يخص صفوفه
            $scope = app(TeacherScopeService::class);
            if ($scope->ownsSection(auth()->user()->id, (int) $request->section_id)) {
                $query->where('section_id', $request->section_id);
            }
        }

        if ($request->term && $request->term != '') {
            $query->where('term', $request->term);
        }

        $grades = $query->with(['student', 'subject', 'grade', 'section'])->get();

        return view('pages.Teachers.dashboard.Grades.report', compact('subjects', 'sections', 'grades'));
    }
}
