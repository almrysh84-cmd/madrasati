<?php

namespace App\Http\Controllers\Students\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Degree;
use App\Models\Quizze;
use Illuminate\Http\Request;

/**
 * أداء الطالب للاختبار — بديل حقيقي عن مكون quiz-taker (Livewire) الذي لم يكن
 * موجوداً أصلاً فكان زر "أداء الاختبار" يعطي 500.
 *
 * التدفق:
 *  - show(): التحقق أن الاختبار يخص صف/فصل/قسم الطالب ثم عرض الأسئلة.
 *  - submit(): تصحيح الأسئلة الموضوعية آلياً، تسجيل الدرجة في degrees (فيرى
 *    المعلم النتيجة في "الطلاب المختبرين")، والأسئلة المقالية تُعلَّم لمراجعة يدوية.
 *  - إعادة الفتح: يحذف المعلم الدرجة (repeat_quizze) فيتمكن الطالب من الأداء مجدداً.
 */
class QuizTakerController extends Controller
{
    /**
     * عرض الاختبار لأدائه
     */
    public function show($quizId)
    {
        $student = auth()->user();
        $quiz = Quizze::with(['questions' => function ($q) {
            $q->orderBy('id');
        }])->findOrFail($quizId);

        $this->assertQuizIsMine($quiz, $student);

        // درجة سابقة؟ عرض النتيجة بدلاً من الأسئلة
        $degree = Degree::where('quizze_id', $quiz->id)
            ->where('student_id', $student->id)
            ->first();

        return view('pages.Students.dashboard.quiz_taker_page', compact('quiz', 'degree'));
    }

    /**
     * تسليم الاختبار وتصحيحه
     */
    public function submit(Request $request, $quizId)
    {
        $student = auth()->user();
        $quiz = Quizze::with('questions')->findOrFail($quizId);
        $this->assertQuizIsMine($quiz, $student);

        if (Degree::where('quizze_id', $quiz->id)->where('student_id', $student->id)->exists()) {
            return redirect()->route('student.take_quiz', $quiz->id)
                ->with('message', 'لقد أدّيت هذا الاختبار مسبقاً.');
        }

        $total = 0;
        $maxScore = 0;
        $needsManual = false;

        foreach ($quiz->questions as $question) {
            $answer = trim((string) $request->input('answer_' . $question->id, ''));
            $maxScore += (float) $question->score;

            if ($question->question_type === 'essay') {
                // الأسئلة المقالية تحتاج تصحيحاً يدوياً من المعلم
                if ($answer !== '') {
                    $needsManual = true;
                }
                continue;
            }

            if ($answer === '') {
                continue; // سؤال متروك = صفر
            }

            // الإجابات الصحيحة: من correct_answers_json إن وُجد، وإلا right_answer
            $correctRaw = is_array($question->correct_answers_json) && !empty($question->correct_answers_json)
                ? $question->correct_answers_json
                : [trim((string) $question->right_answer)];
            $correct = array_map(fn ($c) => mb_strtolower(trim((string) $c), 'UTF-8'), $correctRaw);

            $isCorrect = in_array(mb_strtolower($answer, 'UTF-8'), $correct, true);
            if ($isCorrect) {
                $total += (float) $question->score;
            }
        }

        Degree::create([
            'quizze_id'   => $quiz->id,
            'student_id'  => $student->id,
            'question_id' => null,
            'score'       => $total,
            'abuse'       => 0,
            'date'        => now(),
            'note'        => $needsManual ? 'يحتوي أسئلة مقالية تحتاج تصحيحاً يدوياً من المعلم' : null,
        ]);

        return redirect()->route('student.take_quiz', $quiz->id)
            ->with('message', 'تم تسليم الاختبار بنجاح. درجتك: ' . $total . ' من ' . $maxScore);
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
