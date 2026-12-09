<?php

namespace App\Repository;

use App\Http\Traits\AttachFilesTrait;
use App\Models\Grade;
use App\Models\Homework;
use App\Models\HomeworkQuestion;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Notifications\HomeworkCreatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HomeworkRepository implements HomeworkRepositoryInterface
{

    use AttachFilesTrait;

    /**
     * عرض قائمة الواجبات الخاصة بالمعلم فقط
     */
    public function index()
    {
        $homeworks = Homework::where('teacher_id', auth()->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();
        return view('pages.Teachers.dashboard.Homework.index', compact('homeworks'));
    }

    /**
     * عرض نموذج إضافة واجب جديد
     * المواد المتاحة = مواد المعلم فقط.
     * المراحل/الصفوف/الأقسام المتاحة = أقسام المعلم المُسندة إليه فقط (teacher_section)
     * كي لا يستهدف قسمًا لا يُدرّسه فيختفي الواجب عن طلابه.
     */
    public function create()
    {
        $subjects = Subject::where('teacher_id', auth()->user()->id)->get();

        // نطاق المعلم من الخدمة الموحّدة: صفوف المواد + أقسام teacher_section.
        // يكفي أن يكون للمعلم مادة في صف ليظهر طلابه وأقسامه هنا.
        $scope = app(\App\Services\TeacherScopeService::class);
        $teacherId = auth()->user()->id;
        $sections = $scope->sections($teacherId);
        $allowedGradeIds = $sections->pluck('Grade_id')->unique()->values()->all();
        $allowedClassroomIds = $sections->pluck('Class_id')->unique()->values()->all();
        $allowedSectionIds = $sections->pluck('id')->all();
        $grades = Grade::whereIn('id', $allowedGradeIds)->get();

        return view('pages.Teachers.dashboard.Homework.create', compact(
            'subjects', 'grades', 'allowedClassroomIds', 'allowedSectionIds'
        ));
    }

    /**
     * حفظ واجب جديد
     * يدعم ثلاثة أنواع: file, image, question
     */
    public function store($request)
    {
        DB::beginTransaction();
        try {
            // ملكية: لا يستهدف المعلم إلا صفه (له فيه مادة أو قسم مُسند)
            $scope = app(\App\Services\TeacherScopeService::class);
            if (!$scope->ownsClassroom(auth()->user()->id, (int) $request->Classroom_id)) {
                abort(403, 'هذا الصف خارج نطاقك. اختر أحد صفوفك.');
            }

            $homework = new Homework();
            $homework->title = ['ar' => $request->title_ar, 'en' => $request->title_en];
            $homework->description = ['ar' => $request->description_ar, 'en' => $request->description_en];
            $homework->type = $request->type;
            $homework->due_date = $request->due_date;
            $homework->score = ($request->score === '' || $request->score === null) ? null : (int) $request->score;
            $homework->subject_id = $request->subject_id;
            $homework->grade_id = $request->Grade_id;
            $homework->classroom_id = $request->Classroom_id;
            $homework->section_id = ($request->section_id === '' || $request->section_id === null) ? null : (int) $request->section_id;
            $homework->teacher_id = auth()->user()->id;

            // رفع الملف للنوعين file و image
            if ($request->hasFile('file_name') && in_array($request->type, ['file', 'image'])) {
                // P0-7 fix: uploadFile now returns a sanitized filename; we persist that
                $file_name = $this->uploadFile($request, 'file_name', 'homework');
                $homework->file_name = $file_name;
            } else {
                $homework->file_name = null;
            }

            $homework->save();

            DB::commit();

            // ===== إرسال إشعار لكل الطلاب في الصف المعني (نموذج صفّي) =====
            // (بعد commit حتى لا يُرسل الإشعار إذا فشل حفظ الواجب)
            try {
                $students = Student::where('Grade_id', $homework->grade_id)
                    ->where('Classroom_id', $homework->classroom_id)
                    ->get();

                foreach ($students as $student) {
                    $student->notify(new HomeworkCreatedNotification($homework));
                }
            } catch (\Exception $notifyEx) {
                // لا نُفشل العملية إذا فشل الإشعار — نسجّل الخطأ فقط
                Log::warning('Failed to send homework notification: ' . $notifyEx->getMessage());
            }

            toastr()->success(trans('messages.success'));
            return redirect()->route('homework.index');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /**
     * عرض تفاصيل الواجب (الأسئلة للنوع question)
     */
    public function show($id)
    {
        $homework = Homework::findOrFail($id);

        // التأكد أن هذا الواجب يخص المعلم الحالي
        if ($homework->teacher_id != auth()->user()->id) {
            toastr()->error('لا تملك صلاحية عرض هذا الواجب');
            return redirect()->route('homework.index');
        }

        $questions = HomeworkQuestion::where('homework_id', $id)->get();
        return view('pages.Teachers.dashboard.Homework.show', compact('homework', 'questions'));
    }

    /**
     * عرض نموذج تعديل الواجب
     */
    public function edit($id)
    {
        $homework = Homework::findOrFail($id);

        if ($homework->teacher_id != auth()->user()->id) {
            toastr()->error('لا تملك صلاحية تعديل هذا الواجب');
            return redirect()->route('homework.index');
        }

        $subjects = Subject::where('teacher_id', auth()->user()->id)->get();
        $grades = Grade::all();
        return view('pages.Teachers.dashboard.Homework.edit', compact('homework', 'subjects', 'grades'));
    }

    /**
     * تحديث الواجب
     */
    public function update($request)
    {
        DB::beginTransaction();
        try {
            $homework = Homework::findOrFail($request->id);

            if ($homework->teacher_id != auth()->user()->id) {
                toastr()->error('لا تملك صلاحية تعديل هذا الواجب');
                return redirect()->route('homework.index');
            }

            // ملكية الصف الجديد المحدد أيضاً
            $scope = app(\App\Services\TeacherScopeService::class);
            if (!$scope->ownsClassroom(auth()->user()->id, (int) $request->Classroom_id)) {
                abort(403, 'هذا الصف خارج نطاقك. اختر أحد صفوفك.');
            }

            $homework->title = ['ar' => $request->title_ar, 'en' => $request->title_en];
            $homework->description = ['ar' => $request->description_ar, 'en' => $request->description_en];
            $homework->type = $request->type;
            $homework->due_date = $request->due_date;
            $homework->score = ($request->score === '' || $request->score === null) ? null : (int) $request->score;
            $homework->subject_id = $request->subject_id;
            $homework->grade_id = $request->Grade_id;
            $homework->classroom_id = $request->Classroom_id;
            $homework->section_id = $request->section_id;

            if ($request->hasFile('file_name') && in_array($request->type, ['file', 'image'])) {
                // حذف الملف القديم
                if ($homework->file_name) {
                    $this->deleteFile($homework->file_name, 'homework');
                }
                // P0-7 fix: use sanitized filename returned from uploadFile
                $homework->file_name = $this->uploadFile($request, 'file_name', 'homework');
            }

            $homework->save();

            DB::commit();
            toastr()->success(trans('messages.Update'));
            return redirect()->route('homework.index');
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /**
     * حذف الواجب
     */
    public function destroy($id)
    {
        try {
            $homework = Homework::findOrFail($id);

            if ($homework->teacher_id != auth()->user()->id) {
                toastr()->error('لا تملك صلاحية حذف هذا الواجب');
                return redirect()->route('homework.index');
            }

            // حذف الملف المرفق إن وجد
            if ($homework->file_name) {
                $this->deleteFile($homework->file_name, 'homework');
            }

            $homework->delete();
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * حفظ سؤال جديد للواجب (للنوع question)
     */
    public function storeQuestion($request)
    {
        try {
            $homework = Homework::findOrFail($request->homework_id);

            if ($homework->teacher_id != auth()->user()->id) {
                toastr()->error('لا تملك صلاحية إضافة أسئلة لهذا الواجب');
                return redirect()->back();
            }

            $question = new HomeworkQuestion();
            $question->homework_id = $request->homework_id;
            $question->title = $request->title;

            // نوع السؤال + الخيارات + الإجابة الصحيحة (للتصحيح التفاعلي الآلي)
            $type = $request->input('question_type', 'mcq_single');
            $question->question_type = in_array($type, ['mcq_single', 'true_false', 'essay']) ? $type : 'mcq_single';

            if ($question->question_type === 'true_false') {
                $options = ['صح', 'خطأ'];
                $correct = $request->input('right_answer', 'صح');
                $question->options_json = $options;
                $question->correct_answers_json = [$correct];
                $question->answers = implode(' - ', $options);
                $question->right_answer = $correct;
            } elseif ($question->question_type === 'mcq_single') {
                // الخيارات تأتي نصاً (سطر لكل خيار) أو مفصولة بـ" - "
                $raw = str_replace(["\r\n", "\r"], "\n", (string) $request->input('answers', ''));
                $options = array_values(array_filter(array_map('trim', explode("\n", $raw)), fn ($v) => $v !== ''));
                if (count($options) < 2) {
                    // توافق مع الإدخال القديم (فصل بـ - )
                    $options = array_values(array_filter(array_map('trim', explode(' - ', (string) $request->input('answers', '')))));
                }
                $correct = trim((string) $request->input('right_answer', ''));
                $question->options_json = $options;
                $question->correct_answers_json = $correct !== '' ? [$correct] : null;
                $question->answers = implode(' - ', $options);
                $question->right_answer = $correct;
            } else { // essay
                $question->options_json = null;
                $question->correct_answers_json = null;
                $question->answers = null;
                $question->right_answer = null;
            }

            $question->score = $request->input('score', 5);
            $question->save();

            toastr()->success(trans('messages.success'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /**
     * حذف سؤال من الواجب
     */
    public function destroyQuestion($id)
    {
        try {
            $question = HomeworkQuestion::findOrFail($id);
            if ($question->homework->teacher_id != auth()->user()->id) {
                toastr()->error('لا تملك صلاحية حذف هذا السؤال');
                return redirect()->back();
            }
            $question->delete();
            toastr()->error(trans('messages.Delete'));
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * تنزيل ملف الواجب
     */
    public function download($filename)
    {
        // P0-6 fix: Path Traversal — sanitize with basename()
        $filename = basename($filename);
        if ($filename === '' || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            abort(400, 'Invalid file request');
        }

        $relative = 'attachments/homework/' . $filename;
        if (!\Illuminate\Support\Facades\Storage::disk('upload_attachments')->exists($relative)) {
            abort(404, 'الملف غير موجود');
        }

        return \Illuminate\Support\Facades\Storage::disk('upload_attachments')->download($relative);
    }

    /**
     * عرض تسليمات الطلاب لواجب معيّن (للمعلم).
     */
    public function submissions($id)
    {
        $homework = Homework::with(['subject', 'submissions.student'])->findOrFail($id);

        if ($homework->teacher_id != auth()->user()->id) {
            toastr()->error('لا تملك صلاحية عرض تسليمات هذا الواجب');
            return redirect()->route('homework.index');
        }

        $submissions = $homework->submissions()->orderByDesc('submitted_at')->get();
        return view('pages.Teachers.dashboard.Homework.submissions', compact('homework', 'submissions'));
    }

    /**
     * تقييم تسليم يدوياً (للأسئلة المقالية / الملفات المرفوعة).
     */
    public function gradeSubmission($request, $id)
    {
        try {
            $submission = HomeworkSubmission::findOrFail($id);
            if ($submission->homework->teacher_id != auth()->user()->id) {
                abort(403, 'غير مصرح لك بتقييم هذا التسليم');
            }

            $request->validate([
                'score' => 'nullable|numeric|min:0',
                'teacher_feedback' => 'nullable|string|max:2000',
            ]);

            $maxScore = $submission->homework->score ?? $submission->max_score;
            $submission->score = $request->input('score');
            $submission->max_score = $maxScore;
            $submission->teacher_feedback = $request->input('teacher_feedback');
            $submission->status = 'graded';
            $submission->graded_at = now();
            $submission->save();

            toastr()->success('تم حفظ التقييم');
            return redirect()->back();
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /**
     * تنزيل ملف إجابة طالب (للتسليمات من نوع file/image).
     */
    public function downloadSubmission($id)
    {
        $submission = HomeworkSubmission::findOrFail($id);
        if ($submission->homework->teacher_id != auth()->user()->id) {
            abort(403, 'غير مصرح');
        }
        if (!$submission->file_path) {
            abort(404, 'لا يوجد ملف لهذا التسليم');
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('upload_attachments');
        if (!$disk->exists($submission->file_path)) {
            abort(404, 'الملف غير موجود');
        }
        return $disk->download($submission->file_path);
    }
}
