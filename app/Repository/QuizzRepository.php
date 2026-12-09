<?php

namespace App\Repository;

use App\Models\Grade;
use App\Models\Quizze;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Notifications\QuizPublishedNotification;

class QuizzRepository implements QuizzRepositoryInterface
{

    public function index()
    {
        // P1-3 fix: eager-load subject, teacher, grade to avoid N+1 on quizzes index
        $quizzes = Quizze::with(['subject', 'teacher', 'grade'])->get();
        return view('pages.Quizzes.index', compact('quizzes'));
    }

    public function create()
    {
        $data['grades'] = Grade::all();
        $data['subjects'] = Subject::all();
        $data['teachers'] = Teacher::all();
        return view('pages.Quizzes.create', $data);
    }

    public function store($request)
    {
        try {

            $quizzes = new Quizze();
            $quizzes->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizzes->subject_id = $request->subject_id;
            $quizzes->grade_id = $request->Grade_id;
            $quizzes->classroom_id = $request->Classroom_id;
            // القسم اختياري: إن تُرك فارغاً يصبح الاختبار لكل طلاب الصف.
            $quizzes->section_id = ($request->section_id === '' || $request->section_id === null) ? null : (int) $request->section_id;
            $quizzes->teacher_id = $request->teacher_id;
            $quizzes->save();

            // ===== إرسال إشعار للطلاب المعنيين (القسم إن وُجد، وإلا كل طلاب الصف) =====
            $students = $quizzes->section_id
                ? Student::where('section_id', $quizzes->section_id)->get()
                : Student::where('Grade_id', $quizzes->grade_id)
                    ->where('Classroom_id', $quizzes->classroom_id)->get();
            $subjectName = $quizzes->subject ? $quizzes->subject->getTranslation('name', 'ar') : null;
            $gradeName = $quizzes->grade ? $quizzes->grade->getTranslation('Name', 'ar') : null;
            foreach ($students as $student) {
                $student->notify(new QuizPublishedNotification(
                    $request->Name_ar,
                    $subjectName,
                    $gradeName
                ));
            }

            toastr()->success(trans('messages.success'));
            return redirect()->route('Quizzes.create');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $quizz = Quizze::findorFail($id);
        $data['grades'] = Grade::all();
        $data['subjects'] = Subject::all();
        $data['teachers'] = Teacher::all();
        return view('pages.Quizzes.edit', $data, compact('quizz'));
    }

    public function update($request)
    {
        try {
            $quizz = Quizze::findorFail($request->id);
            $quizz->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $quizz->subject_id = $request->subject_id;
            $quizz->grade_id = $request->Grade_id;
            $quizz->classroom_id = $request->Classroom_id;
            $quizz->section_id = ($request->section_id === '' || $request->section_id === null) ? null : (int) $request->section_id;
            $quizz->teacher_id = $request->teacher_id;
            $quizz->save();
            toastr()->success(trans('messages.Update'));
            return redirect()->route('Quizzes.index');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    public function destroy($request)
    {
        try {
            Quizze::destroy($request->id);
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
