<?php

namespace App\Repository;

use App\Models\Gender;
use App\Models\Specialization;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\TenantContext;
use Exception;
use Illuminate\Support\Facades\Hash;

class TeacherRepository implements TeacherRepositoryInterface
{

    public function getAllTeachers()
    {
        // Eager-load التخصص والنوع لتفادي N+1 في القائمة (كان 56 استعلام → 3).
        return Teacher::with(['specializations', 'genders'])->get();
    }

    public function Getspecialization()
    {
        return specialization::all();
    }

    public function GetGender()
    {
        return Gender::all();
    }

    public function StoreTeachers($request)
    {

        try {
            $Teachers = new Teacher();
            $Teachers->email = $request->Email;
            $Teachers->password =  Hash::make($request->Password);
            $Teachers->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $Teachers->Specialization_id = $request->Specialization_id;
            $Teachers->Gender_id = $request->Gender_id;
            $Teachers->Joining_Date = $request->Joining_Date;
            $Teachers->Address = $request->Address;
            $Teachers->save();

            // ===== ربط المعلم بالفصول/الأقسام المحددة =====
            // attach ببيانات pivot تشمل tenant_id (attach وحدها لا تضبطه).
            if ($request->has('sections') && is_array($request->sections)) {
                $tenantId = app(TenantContext::class)->id();
                $pivot = array_fill_keys($request->sections, ['tenant_id' => $tenantId]);
                $Teachers->Sections()->attach($pivot);
            }

            // ===== ربط المواد المحددة بالمعلم الجديد =====
            // ملاحظة: subjects.teacher_id هو FK واحد (كل مادة لمعلم واحد)
            // لذا نحدّث teacher_id لكل مادة مختارة لتصبح المعلم الجديد
            if ($request->has('subjects') && is_array($request->subjects)) {
                Subject::whereIn('id', $request->subjects)->update(['teacher_id' => $Teachers->id]);
            }

            toastr()->success(trans('messages.success'));
            return redirect()->route('Teachers.create');
        } catch (Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }


    public function editTeachers($id)
    {
        return Teacher::findOrFail($id);
    }


    public function UpdateTeachers($request)
    {
        try {
            $Teachers = Teacher::findOrFail($request->id);
            $Teachers->email = $request->Email;
            // P0-10 fix: only re-hash password when a non-empty value is submitted.
            // Previously this hashed an empty string on every update, locking the teacher out.
            if ($request->filled('Password')) {
                $Teachers->password = Hash::make($request->Password);
            }
            $Teachers->name = ['en' => $request->Name_en, 'ar' => $request->Name_ar];
            $Teachers->Specialization_id = $request->Specialization_id;
            $Teachers->Gender_id = $request->Gender_id;
            $Teachers->Joining_Date = $request->Joining_Date;
            $Teachers->Address = $request->Address;
            $Teachers->save();

            // ===== مزامنة الشعب المرتبطة بالمعلم عند التعديل (sync بـtenant_id) =====
            if ($request->has('sections') && is_array($request->sections)) {
                $tenantId = app(TenantContext::class)->id();
                $pivot = array_fill_keys($request->sections, ['tenant_id' => $tenantId]);
                $Teachers->Sections()->sync($pivot);
            }

            // ===== مزامنة المواد المرتبطة بالمعلم عند التعديل =====
            // subjects.teacher_id NOT NULL (لا نُصفّره)؛ نكتفي بإسناد المواد المختارة
            // لهذا المعلم (مطابقة لسلوك الإنشاء).
            if ($request->has('subjects') && is_array($request->subjects)) {
                Subject::whereIn('id', $request->subjects)->update(['teacher_id' => $Teachers->id]);
            }

            toastr()->success(trans('messages.Update'));
            return redirect()->route('Teachers.index');
        } catch (Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }


    public function DeleteTeachers($request)
    {
        Teacher::findOrFail($request->id)->delete();
        toastr()->error(trans('messages.Delete'));
        return redirect()->route('Teachers.index');
    }
}
