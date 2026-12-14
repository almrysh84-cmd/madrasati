<?php

namespace App\Http\Controllers\Teachers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Degree;
use App\Models\ExamAttempt;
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
        $data['subjects'] = Subject::with(['grade', 'classroom', 'section'])->where('teacher_id', auth()->user()->id)->get();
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
            'duration_minutes' => 'nullable|integer|min:1|max:600',
            'timer_type'       => 'nullable|in:per_question,total',
            'random_count'     => 'nullable|integer|min:1|max:500',
            'max_attempts'     => 'nullable|integer|min:1|max:20',
            'access_code'      => 'nullable|string|max:20',
            'show_answers'     => 'nullable|in:immediately,after_teacher,never',
            'auto_submit_exits'=> 'nullable|integer|min:1|max:50',
            'instructions'     => 'nullable|string|max:3000',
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
            $quizzes->term = 1;
            $this->applyExamSettings($quizzes, $request);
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
        $data['subjects'] = Subject::with(['grade', 'classroom', 'section'])->where('teacher_id', auth()->user()->id)->get();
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
            'duration_minutes' => 'nullable|integer|min:1|max:600',
            'timer_type'       => 'nullable|in:per_question,total',
            'random_count'     => 'nullable|integer|min:1|max:500',
            'max_attempts'     => 'nullable|integer|min:1|max:20',
            'access_code'      => 'nullable|string|max:20',
            'show_answers'     => 'nullable|in:immediately,after_teacher,never',
            'auto_submit_exits'=> 'nullable|integer|min:1|max:50',
            'instructions'     => 'nullable|string|max:3000',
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
            $this->applyExamSettings($quizz, $request);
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

    /**
     * تطبيق إعدادات الاختبار المرنة (المؤقّت، الوصول، المحاولات، النزاهة...)
     */
    private function applyExamSettings(Quizze $quizz, Request $request): void
    {
        $quizz->timer_type = $request->input('timer_type') === 'total' ? 'total' : 'per_question';
        $quizz->duration_minutes = $request->filled('duration_minutes') ? (int) $request->duration_minutes : null;
        $quizz->question_time_seconds = $request->filled('question_time_seconds') ? (int) $request->question_time_seconds : null;
        $quizz->hide_timer = $request->boolean('hide_timer');
        $quizz->hide_progress = $request->boolean('hide_progress');
        $quizz->allow_back = $request->boolean('allow_back');
        $quizz->random_count = $request->filled('random_count') ? (int) $request->random_count : null;
        $quizz->max_attempts = $request->filled('max_attempts') ? (int) $request->max_attempts : null;
        $quizz->access_code = $request->filled('access_code') ? strtoupper(trim($request->access_code)) : null;
        $quizz->show_answers = in_array($request->input('show_answers'), ['immediately', 'after_teacher', 'never'], true)
            ? $request->input('show_answers') : 'immediately';
        $quizz->auto_submit_exits = $request->filled('auto_submit_exits') ? (int) $request->auto_submit_exits : null;
        $quizz->anti_cheat = $request->boolean('anti_cheat');
        $quizz->shuffle_questions = $request->boolean('shuffle_questions');
        $quizz->shuffle_options = $request->boolean('shuffle_options');
        $quizz->instructions = $request->filled('instructions') ? trim((string) $request->instructions) : null;
        $quizz->camera_enabled = $request->boolean('camera_enabled');
    }

    // ==================== مراقبة المحاولات وسجل التدقيق ====================

    /**
     * لوحة متابعة محاولات اختبار: الجارية الآن (تقدّم + وقت متبقٍ + مخالفات)
     * والمكتملة.
     */
    public function attempts($id)
    {
        $quizz = Quizze::findOrFail($id);
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بمتابعة محاولات هذا الاختبار');
        }

        $running = ExamAttempt::with('student')
            ->where('quizze_id', $id)->where('status', 'in_progress')
            ->orderBy('id', 'DESC')->get();
        $finished = ExamAttempt::with('student')
            ->where('quizze_id', $id)->whereIn('status', ['submitted', 'terminated'])
            ->orderBy('id', 'DESC')->get();

        return view('pages.Teachers.dashboard.Quizzes.attempts', compact('quizz', 'running', 'finished'));
    }

    /**
     * تفاصيل محاولة: سجل التدقيق (أحداث الخروج والمخالفات) + الإجابات المحفوظة
     */
    public function attemptShow($attemptId)
    {
        $attempt = ExamAttempt::with(['student', 'quizze'])->findOrFail($attemptId);
        if ($attempt->quizze->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بعرض هذه المحاولة');
        }

        return view('pages.Teachers.dashboard.Quizzes.attempt_show', compact('attempt'));
    }

    /**
     * إجراء إداري: تمديد وقت محاولة جارية
     */
    public function attemptExtend(Request $request, $attemptId)
    {
        $request->validate(['minutes' => 'required|integer|min:1|max:120']);
        $attempt = ExamAttempt::findOrFail($attemptId);
        if ($attempt->quizze->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بتعديل هذه المحاولة');
        }
        if ($attempt->status !== 'in_progress') {
            toastr()->error('المحاولة منتهية — لا يمكن تمديد وقتها');
            return redirect()->back();
        }
        $attempt->extended_seconds += (int) $request->minutes * 60;
        $attempt->save();
        $attempt->logEvent('extended', ['minutes' => (int) $request->minutes, 'by' => 'teacher']);
        toastr()->success('تم تمديد وقت المحاولة ' . $request->minutes . ' دقيقة');
        return redirect()->back();
    }

    /**
     * إجراء إداري: إنهاء محاولة جارية فوراً (تُصحَّح من الإجابات المحفوظة)
     */
    public function attemptTerminate($attemptId)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        if ($attempt->quizze->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بإنهاء هذه المحاولة');
        }
        if ($attempt->status !== 'in_progress') {
            toastr()->error('المحاولة منتهية بالفعل');
            return redirect()->back();
        }
        $attempt->status = 'terminated';
        $attempt->submitted_at = now();
        $attempt->save();
        $attempt->logEvent('terminated_by_teacher', []);

        // تصحيح من آخر إجابات محفوظة وربط الدرجة بالمحاولة
        $quiz = $attempt->quizze;
        $answers = is_array($attempt->progress_json['answers'] ?? null) ? $attempt->progress_json['answers'] : [];
        $total = 0;
        $needsManual = false;
        $questions = Question::whereIn('id', $attempt->question_order ?: [])->get()->keyBy('id');
        foreach (($attempt->question_order ?: []) as $qid) {
            $question = $questions->get($qid);
            if (!$question) continue;
            $answer = trim((string) ($answers[$qid] ?? ''));
            if ($question->question_type === 'essay') {
                if ($answer !== '') $needsManual = true;
                continue;
            }
            if ($answer === '') continue;
            $correctRaw = is_array($question->correct_answers_json) && !empty($question->correct_answers_json)
                ? $question->correct_answers_json : [trim((string) $question->right_answer)];
            $correct = array_map(fn ($c) => mb_strtolower(trim((string) $c), 'UTF-8'), $correctRaw);
            if (in_array(mb_strtolower($answer, 'UTF-8'), $correct, true)) {
                $total += (float) $question->score;
            }
        }
        $attempt->score = $total;
        $attempt->save();
        $degree = Degree::where('quizze_id', $quiz->id)->where('student_id', $attempt->student_id)->first();
        if (!$degree) {
            $degree = new Degree(['quizze_id' => $quiz->id, 'student_id' => $attempt->student_id, 'question_id' => null, 'abuse' => 0]);
        }
        $degree->attempt_id = $attempt->id;
        $degree->score = $total;
        $degree->date = now();
        $degree->note = $needsManual ? 'يحتوي أسئلة مقالية تحتاج تصحيحاً يدوياً — المحاولة أنهىها المعلم' : 'أنهى المعلم هذه المحاولة إدارياً';
        $degree->save();

        toastr()->success('تم إنهاء المحاولة وتصحيحها من الإجابات المحفوظة');
        return redirect()->back();
    }

    /**
     * تصدير نتائج الاختبار CSV (يفتح مباشرة في Excel) — صف لكل محاولة
     */
    public function exportResults($id)
    {
        $quizz = Quizze::with('questions')->findOrFail($id);
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بتصدير نتائج هذا الاختبار');
        }

        $maxScore = (float) $quizz->questions->sum('score');
        $attempts = ExamAttempt::with('student')
            ->where('quizze_id', $id)
            ->whereIn('status', ['submitted', 'terminated'])
            ->orderBy('id')->get();

        $filename = 'results_quiz_' . $id . '_' . now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($attempts, $quizz, $maxScore) {
            // BOM حتى يعرض Excel العربية بشكل صحيح
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, ['الطالب', 'رقم المحاولة', 'الحالة', 'الدرجة', 'من', 'النسبة %',
                'مرات الخروج', 'بدأت', 'سلّمت', 'المدة (دقائق)']);
            foreach ($attempts as $a) {
                $duration = $a->started_at && $a->submitted_at
                    ? round($a->started_at->diffInMinutes($a->submitted_at, true), 1) : '';
                fputcsv($out, [
                    $a->student ? $a->student->name : $a->student_id,
                    $a->attempt_number,
                    $a->status === 'terminated' ? 'أنهىها المعلم' : 'مكتملة',
                    $a->score,
                    $maxScore,
                    $maxScore > 0 ? round(($a->score / $maxScore) * 100, 1) : '',
                    $a->exit_count,
                    optional($a->started_at)->format('Y-m-d H:i'),
                    optional($a->submitted_at)->format('Y-m-d H:i'),
                    $duration,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * تحليلات الأداء: لكل سؤال — عدد المجاب صحيحاً/خطأً/المتروك + متوسط الوقت
     * (يُحسب من محاولات مكتملة فقط، والوقت من الحفظ التلقائي للطالب)
     */
    public function analytics($id)
    {
        $quizz = Quizze::with('questions')->findOrFail($id);
        if ($quizz->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بتحليل نتائج هذا الاختبار');
        }

        $attempts = ExamAttempt::where('quizze_id', $id)
            ->whereIn('status', ['submitted', 'terminated'])
            ->whereNotNull('question_order')->get();

        $rows = [];
        foreach ($quizz->questions as $question) {
            $correctRaw = is_array($question->correct_answers_json) && !empty($question->correct_answers_json)
                ? $question->correct_answers_json : [trim((string) $question->right_answer)];
            $correct = array_map(fn ($c) => mb_strtolower(trim((string) $c), 'UTF-8'), $correctRaw);

            $right = 0;
            $wrong = 0;
            $skipped = 0;
            $timeSum = 0;
            $timeCount = 0;
            $included = 0;

            foreach ($attempts as $a) {
                if (!in_array($question->id, $a->question_order ?: [])) {
                    continue; // سؤال لم يسحبه السحب العشوائي لهذه المحاولة
                }
                $included++;
                $answer = trim((string) ($a->progress_json['answers'][$question->id] ?? ''));
                if ($answer === '') {
                    $skipped++;
                } elseif (in_array(mb_strtolower($answer, 'UTF-8'), $correct, true)) {
                    $right++;
                } else {
                    $wrong++;
                }
                $t = (float) ($a->progress_json['times'][$question->id] ?? 0);
                if ($t > 0) {
                    $timeSum += $t;
                    $timeCount++;
                }
            }

            $rows[] = [
                'question' => $question,
                'included' => $included,
                'right'    => $right,
                'wrong'    => $wrong,
                'skipped'  => $skipped,
                'avgTime'  => $timeCount > 0 ? round($timeSum / $timeCount) : null,
                'success'  => ($right + $wrong) > 0 ? round(($right / ($right + $wrong)) * 100) : null,
            ];
        }

        $avgScore = $attempts->avg('score');
        $maxScore = (float) $quizz->questions->sum('score');

        return view('pages.Teachers.dashboard.Quizzes.analytics', compact('quizz', 'rows', 'attempts', 'avgScore', 'maxScore'));
    }
}
