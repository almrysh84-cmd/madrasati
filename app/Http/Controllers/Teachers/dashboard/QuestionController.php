<?php

namespace App\Http\Controllers\Teachers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quizze;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    /**
     * P0-5 fix: helper to verify that a quizze (and transitively its questions)
     * belongs to the currently authenticated teacher.
     */
    private function assertQuizOwnership($quizze_id)
    {
        $quiz = Quizze::where('id', $quizze_id)
            ->where('teacher_id', auth()->user()->id)
            ->first();
        if (!$quiz) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا الاختبار');
        }
        return $quiz;
    }

    public function store(Request $request)
    {
        try {
            // P0-5 fix: verify the quiz belongs to this teacher before adding a question
            $this->assertQuizOwnership($request->quizz_id);

            $question = new Question();
            $question->title = $request->title;
            $question->answers = $request->answers;
            $question->right_answer = $request->right_answer;
            $question->score = $request->score;
            $question->quizze_id = $request->quizz_id;
            $question->save();
            toastr()->success(trans('messages.success'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }


    public function show($id)
    {
        // P0-5 fix: verify ownership before letting teacher add questions
        $this->assertQuizOwnership($id);
        $quizz_id = $id;
        return view('pages.Teachers.dashboard.Questions.create', compact('quizz_id'));
    }


    public function edit($id)
    {
        $question = Question::with('quizze')->findorFail($id);
        // P0-5 fix: verify the question's quiz belongs to this teacher
        if (!$question->quizze || $question->quizze->teacher_id !== auth()->user()->id) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا السؤال');
        }
        return view('pages.Teachers.dashboard.Questions.edit', compact('question'));
    }


    public function update(Request $request, $id)
    {
        try {
            $question = Question::with('quizze')->findorfail($id);
            // P0-5 fix: verify ownership
            if (!$question->quizze || $question->quizze->teacher_id !== auth()->user()->id) {
                abort(403, 'غير مصرح لك بتعديل هذا السؤال');
            }
            $question->title = $request->title;
            $question->answers = $request->answers;
            $question->right_answer = $request->right_answer;
            $question->score = $request->score;
            $question->save();
            toastr()->success(trans('messages.Update'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }


    public function destroy($id)
    {
        try {
            $question = Question::with('quizze')->findorFail($id);
            // P0-5 fix: verify ownership
            if (!$question->quizze || $question->quizze->teacher_id !== auth()->user()->id) {
                abort(403, 'غير مصرح لك بحذف هذا السؤال');
            }
            $question->delete();
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * تنزيل قالب Excel لأسئلة الاختبار (يُملأ ثم يُستورد).
     */
    public function downloadTemplate()
    {
        $head = ['نص السؤال', 'نوع السؤال', 'الخيار 1', 'الخيار 2', 'الخيار 3', 'الخيار 4', 'الإجابة الصحيحة', 'الدرجة'];
        $rows = [
            $head,
            ['In Romania, it usually ----- in January.', 'اختيار من متعدد', 'snows', 'snowed', 'snowing', 'snow', 'snows', 0.5],
            ['Exhausted means relaxed.', 'صح / خطأ', '', '', '', '', 'خطأ', 0.5],
            ['This exam is good, ________ the previous one was difficult.', 'اختيار من متعدد', 'but', 'so', 'because', 'and', 'but', 0.5],
        ];
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\QuizQuestionsTemplate($rows),
            'quiz_questions_template.xlsx'
        );
    }

    /**
     * صفحة رفع ملف الأسئلة لاختبار معين.
     */
    public function showImportForm($quizze_id)
    {
        $quiz = $this->assertQuizOwnership($quizze_id);
        $questionsCount = \App\Models\Question::where('quizze_id', $quiz->id)->count();
        $totalScore = (float) \App\Models\Question::where('quizze_id', $quiz->id)->sum('score');
        return view('pages.Teachers.dashboard.Questions.import', compact('quiz', 'questionsCount', 'totalScore'));
    }

    /**
     * استيراد الأسئلة من ملف Excel وربطها بالاختبار مباشرة.
     */
    public function import(Request $request, $quizze_id)
    {
        $quiz = $this->assertQuizOwnership($quizze_id);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'اختر ملف Excel أولاً',
            'file.mimes'    => 'الملف يجب أن يكون xlsx أو xls أو csv',
        ]);

        try {
            $import = new \App\Imports\QuizQuestionsImport($quiz->id, auth()->user()->tenant_id);
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));

            $msg = 'تم استيراد ' . $import->inserted . ' سؤالاً بنجاح.';
            if (!empty($import->errors)) {
                $msg .= ' وتم تجاهل ' . count($import->errors) . ' صف: ' . implode(' | ', array_slice($import->errors, 0, 6));
            }
            $total = (float) \App\Models\Question::where('quizze_id', $quiz->id)->sum('score');
            toastr()->success($msg . ' — مجموع درجات الاختبار الآن: ' . $total);
            return redirect()->route('questions.import.form', $quiz->id);
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => 'فشل الاستيراد: ' . $e->getMessage()]);
        }
    }
}
