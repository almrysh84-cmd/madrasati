<?php

namespace App\Repository;

use App\Models\Classroom;
use App\Models\Gender;
use App\Models\Grade;
use App\Models\Image;
use App\Models\My_Parent;
use App\Models\Nationalitie;
use App\Models\Section;
use App\Models\Student;
use App\Models\Type_Blood;
use App\Notifications\NewStudentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StudentRepository implements StudentRepositoryInterface
{


    public function Get_Student()
    {
        // P1-3 fix: eager-load relationships to avoid N+1 queries on the students index page.
        // Use pagination (50 per page) to reduce memory + response size.
        $students = Student::with(['gender', 'grade', 'classroom', 'section', 'Nationality', 'myparent'])
            ->orderBy('id', 'desc')
            ->paginate(50);
        return view('pages.Students.index', compact('students'));
    }

    public function Edit_Student($id)
    {
        $data['Grades'] = Grade::all();
        $data['parents'] = My_Parent::all();
        $data['Genders'] = Gender::all();
        // الجنسيه: جعل اليمني الخيار الأول في القائمة (مبدئياً للمدارس اليمنية).
        $data['nationals'] = Nationalitie::all()->sortBy(
            fn($n) => !preg_match('/يمن|Yemeni/i', (string)($n->Name ?? ''))
        );
        $data['bloods'] = Type_Blood::all();
        $Students =  Student::findOrFail($id);
        return view('pages.Students.edit', $data, compact('Students'));
    }

    public function Show_Student($id) {
        $Student = Student::with(['gender', 'grade', 'classroom', 'section', 'Nationality', 'myparent', 'images'])->findOrFail($id);
        $profile = app(\App\Services\StudentProfileService::class)->profile($Student);
        return view('pages.Students.show', compact('Student', 'profile'));
    }

    public function Update_Student($request)
    {
        try {
            $Edit_Students = Student::findorfail($request->id);
            $Edit_Students->name = ['ar' => $request->name_ar, 'en' => $request->name_en];
            $Edit_Students->email = $request->email;
            // P0-10 fix: only re-hash password when a non-empty value is submitted.
            // Previously this hashed an empty string on every update, locking the student out.
            if ($request->filled('password')) {
                $Edit_Students->password = Hash::make($request->password);
            }
            $Edit_Students->gender_id = $request->gender_id;
            $Edit_Students->nationalitie_id = $request->nationalitie_id;
            $Edit_Students->blood_id = $request->blood_id;
            $Edit_Students->Date_Birth = $request->Date_Birth;
            $Edit_Students->Grade_id = $request->Grade_id;
            $Edit_Students->Classroom_id = $request->Classroom_id;
            $Edit_Students->section_id = $request->section_id;
            $Edit_Students->parent_id = $request->parent_id;
            $Edit_Students->academic_year = $request->academic_year;
            $Edit_Students->save();
            toastr()->success(trans('messages.Update'));
            return redirect()->route('Students.index');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }


    public function Create_Student()
    {

        $data['my_classes'] = Grade::all();
        $data['parents'] = My_Parent::all();
        $data['Genders'] = Gender::all();
        // الجنسيه: جعل اليمني الخيار الأول في القائمة (مبدئياً للمدارس اليمنية).
        $data['nationals'] = Nationalitie::all()->sortBy(
            fn($n) => !preg_match('/يمن|Yemeni/i', (string)($n->Name ?? ''))
        );
        $data['bloods'] = Type_Blood::all();
        return view('pages.Students.add', $data);
    }

    public function Get_classrooms($id)
    {
        $list_classes = Classroom::where("Grade_id", $id)->pluck("Name_Class", "id");
        return $list_classes;
    }

    //Get Sections
    public function Get_Sections($id)
    {
        $list_sections = Section::where("Class_id", $id)->pluck("Name_Section", "id");
        return $list_sections;
    }

    public function Store_Student($request)
    {

        DB::beginTransaction();

        try {
            $students = new Student();
            $students->name = ['en' => $request->name_en, 'ar' => $request->name_ar];

            // قاعدة 4 و 5: حساب دون بريد حقيقي. عند غياب البريد/كلمة المرور
            // نُولّد اسم دخول متسلسلاً فريداً + بريداً اصطناعياً .invalid + كلمة مرور
            // مؤقتة مع إجبار التغيير عند أول دخول.
            $tenantId = app(\App\Services\TenantManager::class)->currentId();
            $generated = ['username' => null, 'password' => null];
            $identity = app(\App\Services\AccountIdentityService::class);

            $email = $request->filled('email') ? $request->email : null;
            $plainPassword = $request->filled('password') ? $request->password : null;
            $mustChange = false;

            if ($tenantId && ($email === null || $plainPassword === null)) {
                [$username, $syntheticEmail] = $identity->generateForTenant($tenantId, 'student');
                $students->username = $username;
                if ($email === null) {
                    $email = $syntheticEmail;
                }
                if ($plainPassword === null) {
                    $plainPassword = $identity->generateTempPassword();
                    $mustChange = true;
                    $generated['username'] = $username;
                    $generated['password'] = $plainPassword;
                }
            }

            $students->email = $email;
            $students->password = Hash::make($plainPassword ?? $request->password);
            $students->must_change_password = $mustChange;
            $students->gender_id = $request->gender_id;
            $students->nationalitie_id = $request->nationalitie_id;
            $students->blood_id = $request->blood_id;
            $students->Date_Birth = $request->Date_Birth;
            $students->Grade_id = $request->Grade_id;
            $students->Classroom_id = $request->Classroom_id;
            $students->section_id = $request->section_id;
            $students->parent_id = $request->parent_id;
            $students->academic_year = $request->academic_year;
            $students->save();

            // insert img
            if ($request->hasfile('photos')) {
                foreach ($request->file('photos') as $file) {
                    // P0-7 fix: validate extension + sanitize filename
                    $ext = strtolower($file->getClientOriginalExtension());
                    $allowed = ['pdf','jpg','jpeg','png','gif','webp','bmp'];
                    if (!in_array($ext, $allowed)) {
                        throw new \Exception('نوع الملف غير مسموح: ' . $ext);
                    }
                    if ($file->getSize() > 10 * 1024 * 1024) {
                        throw new \Exception('حجم الملف يتجاوز الحد المسموح به');
                    }
                    $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $sanitized = \Illuminate\Support\Str::slug($baseName);
                    if ($sanitized === '') {
                        $sanitized = 'file_' . time();
                    }
                    $name = time() . '_' . $sanitized . '.' . $ext;
                    // مسار معزول لكل مدرسة/طالب: tenants/{tenantId}/students/{studentId}
                    // (كان 'attachments/students/'.$students->name حيث name حقل Spatie ترجمة
                    //  يرجع null إذا لم يكن locale ضمن [ar,en] → TypeError = خطأ 500)
                    $file->storeAs('tenants/' . ($students->tenant_id ?? 0) . '/students/' . $students->id, $name, 'upload_attachments');

                    // insert in image_table
                    $images = new Image();
                    $images->filename = $name;
                    $images->imageable_id = $students->id;
                    $images->imageable_type = 'App\Models\Student';
                    $images->save();
                }
            }
            DB::commit(); // insert data

            // ===== إرسال إشعار لولي الأمر (فقط إن كان بريداً حقيقياً، لا اصطناعياً) =====
            if ($students->parent_id) {
                $parent = My_Parent::find($students->parent_id);
                if ($parent && !\App\Services\AccountIdentityService::isSynthetic($parent->email)) {
                    $gradeName = $students->grade ? $students->grade->getTranslation('Name', 'ar') : null;
                    $parent->notify(new NewStudentNotification($request->name_ar, $gradeName));
                }
            }

            // إن وُلّدت بيانات دخول مؤقتة، اعرضها مرة واحدة للمخوّل فقط (لا تُسجَّل في logs).
            if (!empty($generated['username'])) {
                return redirect()->route('Students.create')->with([
                    'generated_credentials' => $generated,
                    'message' => 'تم إنشاء الحساب. سجّل بيانات الدخول التالية فقد تُعرض مرة واحدة: '
                        . 'اسم الدخول: ' . $generated['username'] . ' — كلمة المرور المؤقتة: ' . $generated['password'],
                ]);
            }

            toastr()->success(trans('messages.success'));
            return redirect()->route('Students.create');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function Delete_Student($request)
    {
        Student::destroy($request->id);
        toastr()->error(trans('messages.Delete'));
        return redirect()->route('Students.index');
    }

    public function Upload_attachment($request)
    {
        foreach ($request->file('photos') as $file) {
            // P0-7 fix: validate extension + sanitize filename
            $ext = strtolower($file->getClientOriginalExtension());
            $allowed = ['pdf','jpg','jpeg','png','gif','webp','bmp'];
            if (!in_array($ext, $allowed)) {
                throw new \Exception('نوع الملف غير مسموح: ' . $ext);
            }
            if ($file->getSize() > 10 * 1024 * 1024) {
                throw new \Exception('حجم الملف يتجاوز الحد المسموح به');
            }
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $sanitized = \Illuminate\Support\Str::slug($baseName);
            if ($sanitized === '') {
                $sanitized = 'file_' . time();
            }
            $name = time() . '_' . $sanitized . '.' . $ext;

            // حلّ الطالب (tenant-scoped → يفشل مغلقاً إن لم يتبع مدرستك) لاشتقاق المسار
            $student = Student::find($request->student_id);
            if (!$student) {
                throw new \Exception('طالب غير موجود أو لا يتبع مدرستك');
            }

            // insert in image_table — مع تخزين محتوى الملف داخل DB أولاً (serverless-safe):
            // قرص Vercel للقراءة فقط، فلو حاولنا storeAs قبله لرمى "Unable to create directory".
            $images = new image();
            $images->filename = $name;
            $images->imageable_id = $request->student_id;
            $images->imageable_type = 'App\Models\Student';
            $images->mime_type = $file->getMimeType();
            $images->file_size = $file->getSize();
            $images->file_data = base64_encode(file_get_contents($file->getRealPath()));
            $images->save();

            // الكتابة على القرص best-effort (تعمل محلياً، تُتجاهل بأمان على serverless).
            try {
                $file->storeAs('tenants/' . ($student->tenant_id ?? 0) . '/students/' . $student->id, $name, 'upload_attachments');
            } catch (\Throwable $e) {
                // لا شيء — المحتوى محفوظ في DB.
            }
        }
        toastr()->success(trans('messages.success'));
        return redirect()->route('Students.show', $request->student_id);
    }

    public function Download_attachment($studentId, $filename)
    {
        // تنقية اسم الملف + منع traversal
        $filename = basename($filename);
        if ($filename === '' || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            abort(400, 'طلب ملف غير صالح');
        }

        // حلّ الطالب ضمن سياق المدرسة الحالية (global scope tenant) → fail-closed:
        // طالب مدرسة أخرى يرجع null → 403.
        $student = Student::find($studentId);
        if (!$student) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا الملف');
        }

        // تحقق أن الملف مملوك فعلاً لهذا الطالب
        $image = image::where('imageable_id', $student->id)
            ->where('imageable_type', 'App\Models\Student')
            ->where('filename', $filename)
            ->first();
        if (!$image) {
            abort(404, 'الملف غير موجود');
        }

        // 1) المخزّن في DB (serverless-safe) — المسار الموثوق على Vercel.
        if (!empty($image->file_data)) {
            $raw = base64_decode($image->file_data);
            return response($raw, 200, [
                'Content-Type'        => $image->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length'       => strlen($raw),
            ]);
        }

        // 2) fallback: القرص المحلي (للبيئات غير serverless أو الملفات القديمة).
        $relative = 'tenants/' . ($student->tenant_id ?? 0) . '/students/' . $student->id . '/' . $filename;
        if (Storage::disk('upload_attachments')->exists($relative)) {
            return Storage::disk('upload_attachments')->download($relative);
        }

        abort(404, 'الملف غير موجود');
    }

    public function Delete_attachment($request)
    {
        DB::beginTransaction();

        try {
        // حلّ الطالب ضمن سياق المدرسة (fail-closed) لاشتقاق مسار الحذف الآمن
        $student = Student::find($request->student_id);
        if (!$student) {
            throw new \Exception('طالب غير موجود أو لا يتبع مدرستك');
        }
        // Delete img in server disk
        Storage::disk('upload_attachments')->delete('tenants/' . ($student->tenant_id ?? 0) . '/students/' . $student->id . '/' . basename($request->filename));

        // Delete in data (تحقق ملكية الملف لهذا الطالب)
        image::where('id', $request->id)
            ->where('filename', basename($request->filename))
            ->where('imageable_id', $student->id)
            ->where('imageable_type', 'App\Models\Student')
            ->delete();

        DB::commit(); // insert data

        toastr()->error(trans('messages.Delete'),' ');
        return redirect()->route('Students.show', $request->student_id);

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->route('Students.show', $request->student_id)->withErrors(['error' => $e->getMessage()]);
        }
    }

}
