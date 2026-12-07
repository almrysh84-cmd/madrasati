<?php


namespace App\Repository;


use App\Models\Grade;
use App\Models\Subject;
use App\Models\Teacher;

class SubjectRepository implements SubjectRepositoryInterface
{

    public function index()
    {
        // فلترة حسب الصف والفصل الدراسي والقسم وإظهار المعطّل
        $classroom_id   = request()->get('classroom_id', '');
        $term           = request()->get('term', '');
        $section_id     = request()->get('section_id', '');
        $show_inactive  = request()->get('show_inactive', '');

        $query = Subject::with(['grade', 'classroom', 'section', 'teacher']);

        // المواد غير المفعّلة لا تظهر افتراضياً (قاعدة المنهج).
        if (!$show_inactive) {
            $query->where('is_active', true);
        }

        if ($classroom_id) {
            $query->where('classroom_id', $classroom_id);
        }
        if ($term) {
            $query->where('term', $term);
        }
        if ($section_id) {
            $query->where('section_id', $section_id);
        }

        $subjects = $query->orderBy('classroom_id')->orderBy('section_id')->orderBy('term')->orderBy('id')->paginate(50);

        // جلب كل الصفوف للفلتر
        $classrooms = \App\Models\Classroom::with('Grades')->orderBy('Grade_id')->orderBy('id')->get();
        // أقسام الفصل المحدد للفلتر
        $sections = $classroom_id
            ? \App\Models\Section::where('Class_id', $classroom_id)->orderBy('id')->get()
            : collect();

        return view('pages.Subjects.index', compact(
            'subjects', 'classrooms', 'sections',
            'classroom_id', 'term', 'section_id', 'show_inactive'
        ));
    }

    public function create()
    {
        $grades = Grade::get();
        $teachers = Teacher::get();
        return view('pages.Subjects.create', compact('grades', 'teachers'));
    }


    public function store($request)
    {
        try {
            $subjects = new Subject();
            $subjects->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $subjects->grade_id = $request->Grade_id;
            $subjects->classroom_id = $request->Class_id;
            $subjects->section_id = $request->section_id ?: null;
            $subjects->term = $request->term ?: 1;
            $subjects->is_active = $request->has('is_active');
            $subjects->teacher_id = $request->teacher_id;
            $subjects->save();
            toastr()->success(trans('messages.success'));
            return redirect()->route('subjects.create');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }


    public function edit($id)
    {

        $subject = Subject::findorfail($id);
        $grades = Grade::get();
        $teachers = Teacher::get();
        // أقسام الفصل الحالي ليظهر القسم المحفوظ في قائمة التعديل.
        $sections = $subject->classroom_id
            ? \App\Models\Section::where('Class_id', $subject->classroom_id)->orderBy('id')->get()
            : collect();
        return view('pages.Subjects.edit', compact('subject', 'grades', 'teachers', 'sections'));
    }

    public function update($request)
    {
        try {
            $subjects =  Subject::findorfail($request->id);
            $subjects->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $subjects->grade_id = $request->Grade_id;
            $subjects->classroom_id = $request->Class_id;
            $subjects->section_id = $request->section_id ?: null;
            $subjects->term = $request->term ?: 1;
            $subjects->is_active = $request->has('is_active');
            $subjects->teacher_id = $request->teacher_id;
            $subjects->save();
            toastr()->success(trans('messages.Update'));
            return redirect()->route('subjects.create');
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    public function destroy($request)
    {
        try {
            Subject::destroy($request->id);
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
