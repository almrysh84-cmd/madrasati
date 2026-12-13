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
    public function index(Request $request)
    {
        $student = auth()->user();
        $statusFilter = (string) $request->get('status', 'all');

        // جلب الواجبات الخاصة بصف الطالب (مرحلة + صف). لا نُفلتر بالقسم لأن
        // section_id لدى بعض الطلاب قد يكون خاطئاً في البيانات المستوردة،
        // والنموذج المطلوب: واجب لصف ما يصل لكل طلابه.
        $homeworks = Homework::with(['subject', 'teacher', 'grade', 'classroom', 'section'])
            ->where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            // الأحدث أولاً (طلب صاحب المدرسة): الأحدث إضافةً في الأعلى
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // تسليمات الطالب لتمييز حالة كل واجب
        $subs = HomeworkSubmission::where('student_id', $student->id)
            ->get()->keyBy('homework_id');

        $counts = ['all'=>0,'new'=>0,'inprogress'=>0,'submitted'=>0,'returned'=>0,'late'=>0];
        foreach ($homeworks as $hw) {
            $sub = $subs->get($hw->id);
            $isLate = $hw->due_date && \Carbon\Carbon::parse($hw->due_date)->lt(now()) && !$sub;
            if ($sub) {
                $hw->student_status = $sub->status; // submitted/graded/needs_review
            } else {
                $hw->student_status = $isLate ? 'late' : 'new';
            }
            $counts['all']++;
            if ($hw->student_status === 'needs_review') $counts['returned']++;
            elseif ($hw->student_status === 'graded') $counts['submitted']++;
            elseif ($hw->student_status === 'submitted') $counts['inprogress']++;
            elseif ($hw->student_status === 'late') $counts['late']++;
            else $counts['new']++;
        }

        // فلترة حسب الحالة المطلوبة
        if ($statusFilter !== 'all') {
            $map = [
                'new'        => ['new'],
                'inprogress' => ['submitted'],
                'submitted'  => ['graded'],
                'returned'   => ['needs_review'],
                'late'       => ['late'],
            ];
            $keep = $map[$statusFilter] ?? [];
            $homeworks = $homeworks->filter(fn($h) => in_array($h->student_status, $keep))->values();
        }

        return view('pages.Students.dashboard.homework_index', compact('homeworks', 'statusFilter', 'counts'));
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
            // serverless-safe: ولّد اسم ملف ثابت، خزّن المحتوى في DB أولاً
            // (قرص Vercel للقراءة فقط فيفشل ->store() إن استُدعي أولاً).
            $file = $request->file('answer_file');
            $ext = strtolower($file->getClientOriginalExtension());
            $base = \Illuminate\Support\Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'submission';
            $filename = time() . '_' . $base . '.' . $ext;
            $path = 'attachments/homework_submissions/' . $filename;
            $data['file_path'] = $path;
            \App\Models\FileBlob::storeBlob($path, $file);
            // القرص best-effort.
            try {
                $file->storeAs('attachments/homework_submissions', $filename, 'upload_attachments');
            } catch (\Throwable $e) {
                // لا شيء — المحتوى محفوظ في DB.
            }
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
        return \App\Models\FileBlob::downloadResponse($relative, $filename);
    }
}
