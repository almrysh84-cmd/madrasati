<?php

namespace App\Http\Controllers\Students\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Degree;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Quizze;
use Illuminate\Http\Request;

/**
 * أداء الطالب للاختبار — نظام محاولات كامل (مستوحى من MegaExams):
 *
 *  - show(): شاشة تمهيد (اسم، مادة، عدد أسئلة، مدة، تعليمات) — المؤقّت لا
 *    يبدأ إلا عند ضغط "بدء الاختبار"، أو مشغّل الأداء إن وُجدت محاولة جارية.
 *  - start(): التحقق من رمز الوصول وحد المحاولات، ثم إنشاء محاولة بـ Snapshot
 *    لترتيب الأسئلة (خلط + سحب عشوائي) والخيارات (خلط) خاصاً بهذه المحاولة.
 *  - heartbeat(): حفظ تلقائي دوري للإجابات والتقدّم (يُستعاد عند التحديث)،
 *    ونبض حيّ تُتابع به لوحة المعلم.
 *  - event(): تسجيل أحداث الخروج من التبويب/الشاشة (سجل تدقيق) + تسليم
 *    تلقائي اختياري عند تجاوز الحد الذي يحدده المعلم.
 *  - submit(): تصحيح آلي على أسئلة الـ Snapshot فقط، حماية من التسليم
 *    المزدوج (تحديث ذرّي للحالة)، وربط الدرجة بالمحاولة.
 */
class QuizTakerController extends Controller
{
    // ==================== العرض ====================

    public function show($quizId)
    {
        try {
            return $this->showInner($quizId);
        } catch (\Throwable $e) {
            // DIAG (مؤقت): عرض رسالة الخطأ لتحديد السبب ثم يُحذف
            return response('<h3>DIAG ERROR:</h3><pre>' . e($e->getMessage() . "\n\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>', 500);
        }
    }

    private function showInner($quizId)
    {
        $student = auth()->user();
        $quiz = Quizze::with(['questions' => function ($q) {
            $q->orderBy('id');
        }])->findOrFail($quizId);
        $this->assertQuizIsMine($quiz, $student);

        // محاولة جارية؟ متابعة الأداء مباشرة
        $attempt = $this->currentAttempt($quiz->id, $student->id);
        if ($attempt) {
            return $this->renderTake($quiz, $attempt);
        }

        $degree = Degree::where('quizze_id', $quiz->id)->where('student_id', $student->id)->first();
        [$used, $attemptsLeft] = $this->attemptsInfo($quiz, $student->id);

        return view('pages.Students.dashboard.quiz_taker_page', [
            'mode'         => 'intro',
            'quiz'         => $quiz,
            'degree'       => $degree,
            'used'         => $used,
            'attemptsLeft' => $attemptsLeft,
            'questionsCount' => $this->effectiveCount($quiz, $quiz->questions->count()),
        ]);
    }

    /**
     * بدء محاولة جديدة (زر "بدء الاختبار") — المؤقّت يبدأ من هنا
     */
    public function start(Request $request, $quizId)
    {
        $student = auth()->user();
        $quiz = Quizze::with('questions')->findOrFail($quizId);
        $this->assertQuizIsMine($quiz, $student);

        // محاولة جارية؟ استئناف بدل إنشاء محاولة جديدة
        if ($this->currentAttempt($quiz->id, $student->id)) {
            return redirect()->route('student.take_quiz', $quiz->id);
        }

        [$used, $attemptsLeft] = $this->attemptsInfo($quiz, $student->id);
        if ($attemptsLeft !== null && $attemptsLeft <= 0) {
            return redirect()->route('student.take_quiz', $quiz->id)
                ->with('error', 'لقد استهلكت جميع محاولات هذا الاختبار (' . $quiz->max_attempts . ').');
        }

        // رمز الوصول (مقارنة آمنة timing-safe)
        if (!empty($quiz->access_code)) {
            $code = trim((string) $request->input('access_code', ''));
            if ($code === '' || !hash_equals((string) $quiz->access_code, $code)) {
                return redirect()->route('student.take_quiz', $quiz->id)
                    ->with('error', 'رمز الوصول غير صحيح. اطلب الرمز من معلمك.');
            }
        }

        // الكاميرا اختيارية: قرار الطالب يُسجَّل في سجل التدقيق (موافقة صريحة)
        $cameraDecision = null;
        if ($quiz->camera_enabled) {
            $cameraDecision = $request->input('camera_consent') === 'accepted' ? 'accepted' : 'declined';
            if ($cameraDecision === 'declined') {
                return redirect()->route('student.take_quiz', $quiz->id)
                    ->with('error', 'هذا الاختبار يتطلب الموافقة على مراقبة الكاميرا. يمكنك مراجعة سياسة الخصوصية أو رفضه.');
            }
        }

        // ======== Snapshot: ترتيب أسئلة هذه المحاولة (خلط + سحب عشوائي) ========
        $allIds = Question::where('quizze_id', $quiz->id)->orderBy('id')->pluck('id')->all();
        if ($quiz->shuffle_questions) {
            shuffle($allIds);
        }
        if ($quiz->random_count && $quiz->random_count > 0 && $quiz->random_count < count($allIds)) {
            $allIds = array_slice($allIds, 0, $quiz->random_count);
        }

        // ======== Snapshot: خلط خيارات كل سؤال ========
        $optionOrder = [];
        if ($quiz->shuffle_options) {
            foreach (Question::whereIn('id', $allIds)->get() as $q) {
                $opts = $this->optionsOf($q);
                if (count($opts) > 1) {
                    shuffle($opts);
                }
                $optionOrder[$q->id] = $opts;
            }
        }

        $attempt = ExamAttempt::create([
            'quizze_id'      => $quiz->id,
            'student_id'     => $student->id,
            'attempt_number' => $used + 1,
            'status'         => 'in_progress',
            'question_order' => array_map('strval', $allIds),
            'option_order'   => $optionOrder ?: null,
            'started_at'     => now(),
        ]);
        if ($cameraDecision) {
            $attempt->logEvent('camera_consent', ['decision' => $cameraDecision]);
        }

        return redirect()->route('student.take_quiz', $quiz->id);
    }

    // ==================== أثناء الأداء ====================

    /**
     * نبض دوري: حفظ تلقائي للإجابات + تحديث آخر ظهور (مراقبة المعلم)
     */
    public function heartbeat(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        if ((int) $attempt->student_id !== (int) auth()->user()->id) {
            abort(403);
        }
        if ($attempt->status !== 'in_progress') {
            return response()->json(['status' => $attempt->status]);
        }

        // فرض مهلة المؤقّت العام على الخادم (لا نعتمد على ساعة المتصفح)
        $quiz = $attempt->quizze;
        if ($quiz->timer_type === 'total' && $quiz->duration_minutes && $attempt->started_at) {
            $deadline = $attempt->started_at->timestamp
                + ((int) $quiz->duration_minutes * 60)
                + (int) $attempt->extended_seconds;
            if (now()->timestamp >= $deadline) {
                $this->autoSubmit($attempt, 'انتهاء وقت الاختبار');
                return response()->json(['status' => 'submitted', 'auto_submitted' => true]);
            }
        }

        // الحقول تصل من FormData كسلاسل JSON — نفكّها يدوياً
        $data = $request->validate([
            'answers' => 'nullable',
            'idx'     => 'nullable|integer',
            'times'   => 'nullable',
        ]);
        $decodeArr = function ($v) {
            if (is_array($v)) {
                return $v;
            }
            if (is_string($v) && $v !== '') {
                $d = json_decode($v, true);
                return is_array($d) ? $d : null;
            }

            return null;
        };

        $progress = is_array($attempt->progress_json) ? $attempt->progress_json : [];
        if (($decoded = $decodeArr($data['answers'] ?? null)) !== null) {
            $progress['answers'] = $decoded;
        }
        if (isset($data['idx'])) {
            $progress['idx'] = (int) $data['idx'];
        }
        if (($decoded = $decodeArr($data['times'] ?? null)) !== null) {
            $progress['times'] = $decoded;
        }
        $attempt->progress_json = $progress;
        $attempt->last_seen_at = now();
        $attempt->save();

        return response()->json(['ok' => true, 'status' => 'in_progress']);
    }

    /**
     * أحداث النزاهة: exit = مغادرة التبويب/الصفحة، return = العودة.
     * عند تجاوز الحد (auto_submit_exits) يُسلَّم الاختبار تلقائياً من الإجابات المحفوظة.
     */
    public function event(Request $request, $attemptId)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        if ((int) $attempt->student_id !== (int) auth()->user()->id) {
            abort(403);
        }
        if ($attempt->status !== 'in_progress') {
            return response()->json(['status' => $attempt->status]);
        }

        $type = $request->input('type') === 'return' ? 'return' : 'exit';

        if ($type === 'exit') {
            // تتبع النزاهة مفعّل؟ إن لم يُفعل لا نُسجّل أحداث الخروج
            if ($attempt->quizze->anti_cheat) {
                $attempt->exit_count = $attempt->exit_count + 1;
                $attempt->last_exit_at = now();
                $attempt->save();
                $attempt->logEvent('exit', ['count' => $attempt->exit_count]);

                $limit = $attempt->quizze->auto_submit_exits;
                if ($limit && $limit > 0 && $attempt->exit_count >= $limit) {
                    $this->autoSubmit($attempt, 'تجاوز حد الخروج من الشاشة (' . $limit . ' مرات)');
                    return response()->json([
                        'ok'             => true,
                        'auto_submitted' => true,
                        'status'         => 'submitted',
                    ]);
                }
            }
        } else {
            $attempt->logEvent('return', ['count' => $attempt->exit_count]);
        }

        return response()->json(['ok' => true, 'exits' => $attempt->exit_count]);
    }

    // ==================== التسليم ====================

    public function submit(Request $request, $quizId)
    {
        $student = auth()->user();
        $quiz = Quizze::with('questions')->findOrFail($quizId);
        $this->assertQuizIsMine($quiz, $student);

        $attempt = $this->currentAttempt($quiz->id, $student->id);
        if (!$attempt) {
            return redirect()->route('student.take_quiz', $quiz->id)
                ->with('error', 'لا توجد محاولة جارية لهذا الاختبار.');
        }

        // حماية من التسليم المزدوج: تحديث ذرّي للحالة (ينجح مرة واحدة فقط)
        $updated = ExamAttempt::where('id', $attempt->id)
            ->where('status', 'in_progress')
            ->update(['status' => 'submitted', 'submitted_at' => now()]);
        if ($updated === 0) {
            return redirect()->route('student.attempts.history')
                ->with('message', 'تم تسليم هذه المحاولة مسبقاً.');
        }
        $attempt->refresh();

        $answers = [];
        foreach ($quiz->questions as $question) {
            $answers[$question->id] = trim((string) $request->input('answer_' . $question->id, ''));
        }
        $this->persistAnswers($attempt, $answers);

        [$total, $maxScore, $needsManual] = $this->gradeAttempt($quiz, $attempt, $answers);
        $attempt->score = $total;
        $attempt->save();

        $this->upsertDegree($quiz, $student->id, $attempt, $total, $needsManual, null);

        $message = $quiz->show_answers === 'immediately'
            ? 'تم تسليم الاختبار بنجاح. درجتك: ' . $total . ' من ' . $maxScore
            : 'تم تسليم الاختبار بنجاح.' . ($quiz->show_answers === 'after_teacher' ? ' ستظهر نتيجتك بعد سماح المعلم.' : '');

        return redirect()->route('student.attempts.history')->with('message', $message);
    }

    /**
     * تسليم تلقائي (انتهاء الوقت/تجاوز حد الخروج) — يصحّح من الإجابات المحفوظة
     */
    private function autoSubmit(ExamAttempt $attempt, string $reason): void
    {
        // تحديث ذرّي: محاولة واحدة فقط تسلّم
        $updated = ExamAttempt::where('id', $attempt->id)
            ->where('status', 'in_progress')
            ->update(['status' => 'submitted', 'submitted_at' => now()]);
        if ($updated === 0) {
            return;
        }
        $attempt->refresh();

        $quiz = $attempt->quizze;
        $answers = is_array($attempt->progress_json['answers'] ?? null)
            ? $attempt->progress_json['answers'] : [];

        [$total, , $needsManual] = $this->gradeAttempt($quiz, $attempt, $answers);
        $attempt->score = $total;
        $attempt->save();
        $attempt->logEvent('auto_submitted', ['reason' => $reason]);

        $this->upsertDegree($quiz, $attempt->student_id, $attempt, $total, $needsManual, $reason);
    }

    // ==================== سجل محاولات الطالب ====================

    public function myAttempts()
    {
        $student = auth()->user();
        $attempts = ExamAttempt::with('quizze.subject')
            ->where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'terminated'])
            ->orderBy('id', 'DESC')
            ->get();

        return view('pages.Students.dashboard.attempts_history', compact('attempts'));
    }

    // ==================== مساعدات ====================

    private function currentAttempt($quizId, $studentId)
    {
        return ExamAttempt::where('quizze_id', $quizId)
            ->where('student_id', $studentId)
            ->where('status', 'in_progress')
            ->latest('id')
            ->first();
    }

    /** [عدد المحاولات المستهلكة، المتبقية (null = بلا حد)] */
    private function attemptsInfo(Quizze $quiz, $studentId): array
    {
        $used = ExamAttempt::where('quizze_id', $quiz->id)
            ->where('student_id', $studentId)
            ->whereIn('status', ['submitted', 'terminated'])
            ->count();
        $left = $quiz->max_attempts && $quiz->max_attempts > 0
            ? max(0, $quiz->max_attempts - $used)
            : null;

        return [$used, $left];
    }

    private function effectiveCount(Quizze $quiz, int $total): int
    {
        if ($quiz->random_count && $quiz->random_count > 0) {
            return min($quiz->random_count, $total);
        }

        return $total;
    }

    /**
     * مشغّل الأداء: أسئلة الـ Snapshot بترتيبها + خياراتها المخلوطة + مهلة الانتهاء
     */
    private function renderTake(Quizze $quiz, ExamAttempt $attempt)
    {
        $student = auth()->user();
        $questions = Question::whereIn('id', $attempt->question_order ?: [])->get()
            ->sortBy(function ($q) use ($attempt) {
                return array_search($q->id, $attempt->question_order);
            })->values();

        // مهلة انتهاء المحاولة في وضع المؤقّت العام (بدء + مدة + تمديد المعلم)
        $deadlineEpoch = null;
        $serverNow = now()->timestamp;
        if ($quiz->timer_type === 'total' && $quiz->duration_minutes && $attempt->started_at) {
            $deadlineEpoch = $attempt->started_at->timestamp
                + ((int) $quiz->duration_minutes * 60)
                + (int) $attempt->extended_seconds;
        }

        return view('pages.Students.dashboard.quiz_taker_page', [
            'mode'          => 'take',
            'quiz'          => $quiz,
            'attempt'       => $attempt,
            'questions'     => $questions,
            'optionOrder'   => $attempt->option_order,
            'savedAnswers'  => is_array($attempt->progress_json['answers'] ?? null) ? $attempt->progress_json['answers'] : [],
            'deadlineEpoch' => $deadlineEpoch,
            'serverNow'     => $serverNow,
        ]);
    }

    /**
     * تصحيح أسئلة المحاولة (على أسئلة الـ Snapshot فقط) → [الدرجة، الكلي، يحتاج تصحيحاً يدوياً]
     */
    private function gradeAttempt(Quizze $quiz, ExamAttempt $attempt, array $answers): array
    {
        $total = 0;
        $maxScore = 0;
        $needsManual = false;

        $questions = Question::whereIn('id', $attempt->question_order ?: [])->get()
            ->keyBy('id');

        foreach (($attempt->question_order ?: []) as $qid) {
            $question = $questions->get($qid);
            if (!$question) {
                continue;
            }
            $answer = trim((string) ($answers[$qid] ?? ''));
            $maxScore += (float) $question->score;

            if ($question->question_type === 'essay') {
                if ($answer !== '') {
                    $needsManual = true;
                }
                continue;
            }

            if ($answer === '') {
                continue; // سؤال متروك = صفر
            }

            $correctRaw = is_array($question->correct_answers_json) && !empty($question->correct_answers_json)
                ? $question->correct_answers_json
                : [trim((string) $question->right_answer)];
            $correct = array_map(fn ($c) => mb_strtolower(trim((string) $c), 'UTF-8'), $correctRaw);

            if (in_array(mb_strtolower($answer, 'UTF-8'), $correct, true)) {
                $total += (float) $question->score;
            }
        }

        return [$total, $maxScore, $needsManual];
    }

    private function persistAnswers(ExamAttempt $attempt, array $answers): void
    {
        $progress = is_array($attempt->progress_json) ? $attempt->progress_json : [];
        $progress['answers'] = $answers;
        $attempt->progress_json = $progress;
        $attempt->save();
    }

    /**
     * درجة الاختبار: إنشاء أو تحديث (إعادة المحاولة تحدّث الدرجة بآخر محاولة)
     */
    private function upsertDegree(Quizze $quiz, $studentId, ExamAttempt $attempt, $total, bool $needsManual, ?string $autoReason): void
    {
        $degree = Degree::where('quizze_id', $quiz->id)->where('student_id', $studentId)->first();
        if (!$degree) {
            $degree = new Degree([
                'quizze_id'   => $quiz->id,
                'student_id'  => $studentId,
                'question_id' => null,
                'abuse'       => 0,
            ]);
        }
        $degree->attempt_id = $attempt->id;
        $degree->score = $total;
        $degree->date = now();
        $note = [];
        if ($needsManual) {
            $note[] = 'يحتوي أسئلة مقالية تحتاج تصحيحاً يدوياً من المعلم';
        }
        if ($autoReason) {
            $note[] = 'تسليم تلقائي: ' . $autoReason;
        }
        $degree->note = $note ? implode(' — ', $note) : null;
        $degree->save();
    }

    /** خيارات السؤال — نفس منطق الواجهة */
    private function optionsOf($question): array
    {
        if ($question->question_type === 'true_false') {
            return ['صح', 'خطأ'];
        }
        if (!empty($question->options_json) && is_array($question->options_json)) {
            return array_values($question->options_json);
        }

        return array_values(array_filter(array_map('trim', explode(' - ', (string) $question->answers))));
    }

    /**
     * عزل: الاختبار يجب أن يخص صف/فصل الطالب نفسه (نموذج صفّي — لا قسم).
     */
    private function assertQuizIsMine(Quizze $quiz, $student): void
    {
        if ((int) $quiz->grade_id !== (int) $student->Grade_id
            || (int) $quiz->classroom_id !== (int) $student->Classroom_id) {
            abort(403, 'هذا الاختبار غير مخصص لصفك');
        }
    }
}
