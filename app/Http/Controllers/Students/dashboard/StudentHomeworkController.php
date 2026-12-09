<?php

namespace App\Http\Controllers\Students\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentHomeworkController extends Controller
{
    /**
     * عرض قائمة الواجبات الخاصة بالطالب المسجّل دخوله
     * بناءً على مرحلته/صفه/قسمه.
     */
    public function index()
    {
        $student = auth()->user();

        // جلب الواجبات الخاصة بصف الطالب (مرحلة + صف). لا نُفلتر بالقسم لأن
        // section_id لدى بعض الطلاب قد يكون خاطئاً في البيانات المستوردة،
        // والنموذج المطلوب: واجب لصف ما يصل لكل طلابه.
        $homeworks = Homework::with(['subject', 'teacher', 'grade', 'classroom', 'section'])
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pages.Students.dashboard.homework_index', compact('homeworks'));
    }

    /**
     * عرض تفاصيل واجب محدد للطالب.
     */
    public function show($id)
    {
        $student = auth()->user();
        $homework = Homework::with(['subject', 'teacher', 'questions'])
            ->findOrFail($id);

        // التأكد من أن الواجب يخص صف الطالب (مرحلة + صف)
        if ($homework->grade_id != $student->Grade_id
            || $homework->classroom_id != $student->Classroom_id) {
            abort(403, 'هذا الواجب غير مخصص لصفك');
        }

        // تسليم الطالب الحالي (إن وجد) لعرض حالته/درجته
        $submission = HomeworkSubmission::where('homework_id', $homework->id)
            ->where('student_id', $student->id)
            ->first();

        return view('pages.Students.dashboard.homework_show', compact('homework', 'submission'));
    }

    /**
     * تسليم الواجب: رفع ملف/صورة الإجابة (للنوع file/image) أو إجابة الأسئلة
     * التفاعلية (mcq/true_false تُصحَّح آلياً، essay تُعلَّم لمراجعة المعلم).
     */
    public function submit(Request $request, $id)
    {
        $student = auth()->user();
        $homework = Homework::with('questions')->findOrFail($id);

        if ($homework->grade_id != $student->Grade_id
            || $homework->classroom_id != $student->Classroom_id) {
            abort(403, 'هذا الواجب غير مخصص لصفك');
        }

        // منع التسليم المزدوج: إن سلَّم مسبقاً نُعيده للصفحة مع تنبيه
        $existing = HomeworkSubmission::where('homework_id', $homework->id)
            ->where('student_id', $student->id)->first();
        if ($existing) {
            return redirect()->route('student.homework.show', $homework->id)
                ->with('info', 'لقد سلّمت هذا الواجب مسبقاً.');
        }

        $data = [
            'homework_id' => $homework->id,
            'student_id' => $student->id,
            'submitted_at' => now(),
            'status' => 'submitted',
        ];

        // ===== النوع file/image: رفع ملف/صورة الإجابة =====
        if (in_array($homework->type, ['file', 'image'])) {
            $request->validate([
                'answer_file' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240',
            ], [
                'answer_file.required' => 'يرجى رفع ملف/صورة الإجابة',
                'answer_file.max' => 'حجم الملف يتجاوز 10 ميغابايت',
            ]);
            $path = $request->file('answer_file')->store('attachments/homework_submissions', 'upload_attachments');
            $data['file_path'] = $path;
            // لا تصحيح آلي — يحتاج مراجعة المعلم
            $data['status'] = 'needs_review';
        }

        // ===== النوع question: جمع إجابات الأسئلة + تصحيح آلي للموضوعية =====
        if ($homework->type === 'question' && $homework->questions->isNotEmpty()) {
            $answers = [];
            $total = 0.0;
            $maxScore = 0.0;
            $needsReview = false;

            foreach ($homework->questions as $q) {
                $ans = trim((string) $request->input('answer_' . $q->id, ''));
                $answers[$q->id] = $ans;
                $maxScore += (float) ($q->score ?? 0);

                if ($q->question_type === 'essay') {
                    $needsReview = true; // المقالي يحتاج تصحيحاً يدوياً
                    continue;
                }
                if ($ans === '') {
                    continue; // متروك = صفر
                }
                // مطابقة غير حساسة للحالة مع أحد الإجابات الصحيحة
                $correct = array_map('mb_strtolower', array_map('trim', $q->correct_array));
                if (in_array(mb_strtolower(trim($ans)), $correct, true)) {
                    $total += (float) ($q->score ?? 0);
                }
            }

            $data['answers'] = $answers;
            $data['score'] = $needsReview ? $total : $total; // نحفظ الجزء المصحح آلياً
            $data['max_score'] = $maxScore;
            $data['status'] = $needsReview ? 'needs_review' : 'graded';
            if (!$needsReview) {
                $data['graded_at'] = now();
            }
            // إن كان الواجب غير مقيّم بدرجة (score فارغ) نُبقي الدرجة بدون وزن نهائي
            if (!$homework->is_graded) {
                $data['score'] = null;
                $data['max_score'] = null;
                $data['status'] = $needsReview ? 'needs_review' : 'submitted';
            }
        }

        HomeworkSubmission::create($data);

        $msg = 'تم تسليم الواجب بنجاح.';
        if (($data['status'] ?? '') === 'graded' && isset($total)) {
            $msg = 'تم تسليم الواجب وتصحيحه آلياً. درجتك: ' . $total . ' من ' . $maxScore;
        } elseif (($data['status'] ?? '') === 'needs_review') {
            $msg = 'تم تسليم الواجب. سيصحّحه المعلم ويظهر لك تقييمه قريباً.';
        }

        return redirect()->route('student.homework.show', $homework->id)->with('message', $msg);
    }

    /**
     * تنزيل ملف الواجب للطالب.
     */
    public function download($filename)
    {
        // P0-6 fix: Path Traversal — sanitize filename
        $filename = basename($filename);
        if ($filename === '' || strpos($filename, '/') !== false || strpos($filename, '\\') !== false) {
            abort(400, 'Invalid file request');
        }

        $relative = 'attachments/homework/' . $filename;
        if (!Storage::disk('upload_attachments')->exists($relative)) {
            abort(404, 'الملف غير موجود');
        }

        return Storage::disk('upload_attachments')->download($relative);
    }
}
