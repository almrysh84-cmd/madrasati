<?php

namespace App\Http\Controllers\Students\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Degree;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Library;
use App\Models\online_class;
use App\Models\Quizze;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * StudentDashboardController
 *
 * صفحات إثرائية لتجربة الطالب: درجاتي / إنجازاتي / مساعدة / تنزيل ملف صفّي.
 * كلها مقيّدة بصف الطالب (المرحلة + الصف + القسم) ولا تصل لبيانات مدارس أو طلاب آخرين.
 */
class StudentDashboardController extends Controller
{
    /** اتجاه RTL آمن لاسم المادة */
    private function subjectName($s): string
    {
        return $s ? $s->getTranslation('name', 'ar') : 'مادة';
    }

    /**
     * صفحة «درجاتي»: درجات الاختبارات + تسليمات الواجب، مع التاريخ والنوع
     * وملاحظة المعلم، وتمييز المنشور عمّا لم يُعتمد بعد.
     */
    public function grades(Request $request)
    {
        $student = auth()->user();

        // فلترة المادة (اختياري)
        $subjectFilter = (int) $request->get('subject', 0);

        // ===== درجات الاختبارات =====
        $degreesQuery = Degree::with('quizze.subject')
            ->where('student_id', $student->id)
            ->whereHas('quizze', function ($q) use ($student) {
                $q->whereHas('subject', function ($sq) use ($student) {
                    $sq->where('grade_id', $student->Grade_id)
                        ->where('classroom_id', $student->Classroom_id);
                });
            });
        if ($subjectFilter) {
            $degreesQuery->whereHas('quizze.subject', fn($q) => $q->where('id', $subjectFilter));
        }
        $degrees = (clone $degreesQuery)->orderByDesc('date')->orderByDesc('id')->get()
            ->map(function ($d) {
                return (object) [
                    'kind'         => 'exam',
                    'title'        => $d->quizze ? $d->quizze->getTranslation('name', 'ar') : 'اختبار',
                    'subject'      => $d->quizze && $d->quizze->subject ? $this->subjectName($d->quizze->subject) : '—',
                    'subject_id'   => $d->quizze && $d->quizze->subject ? $d->quizze->subject->id : null,
                    'score'        => $d->score,
                    'max'          => $d->quizze ? ($d->quizze->degree ?? null) : null,
                    'date'         => $d->date,
                    'feedback'     => $d->note,
                    'status'       => $d->abuse == '1' ? 'cancelled' : 'published',
                    'status_label' => $d->abuse == '1' ? 'ملغي' : 'منشور',
                    'url'          => $d->quizze ? url('/en/student_subjects/' . ($d->quizze->subject->id ?? 0)) : null,
                ];
            });

        // ===== تسليمات الواجب (درجاتها) =====
        $hwQuery = HomeworkSubmission::with('homework.subject')
            ->where('student_id', $student->id)
            ->whereHas('homework', function ($q) use ($student) {
                $q->where('grade_id', $student->Grade_id)
                    ->where('classroom_id', $student->Classroom_id);
            });
        if ($subjectFilter) {
            $hwQuery->whereHas('homework.subject', fn($q) => $q->where('id', $subjectFilter));
        }
        $submissions = (clone $hwQuery)->orderByDesc('submitted_at')->get()
            ->map(function ($s) {
                $hw = $s->homework;
                return (object) [
                    'kind'         => 'homework',
                    'title'        => $hw ? $hw->getTranslation('title', 'ar') : 'واجب',
                    'subject'      => $hw && $hw->subject ? $this->subjectName($hw->subject) : '—',
                    'subject_id'   => $hw && $hw->subject ? $hw->subject->id : null,
                    'score'        => $s->score !== null ? (float) $s->score : null,
                    'max'          => $s->max_score !== null ? (float) $s->max_score : ($hw ? $hw->score : null),
                    'date'         => $s->graded_at ?: $s->submitted_at,
                    'feedback'     => $s->teacher_feedback,
                    'status'       => $s->status,
                    'status_label' => $this->submissionLabel($s->status),
                    'url'          => $hw ? url('/en/my_homework/' . $hw->id) : null,
                ];
            });

        $rows = $degrees->concat($submissions)->sortByDesc(fn($r) => strtotime((string) $r->date) ?: 0)->values();

        // قائمة المواد للفلتر
        $subjects = Subject::where('grade_id', $student->Grade_id)
            ->where('classroom_id', $student->Classroom_id)
            ->get(['id', 'name'])
            ->sortBy(fn($s) => $s->getTranslation('name', 'ar'))
            ->values();

        // ملخص
        $published = $rows->where('status', 'published')->concat($rows->where('status', 'graded'));
        $avg = $published->count() ? round($published->avg(fn($r) => $r->score !== null ? (float) $r->score : 0), 1) : 0;

        return view('pages.Students.dashboard.grades', compact('rows', 'subjects', 'subjectFilter', 'avg'));
    }

    /**
     * صفحة «إنجازاتي»: شارات تُحتسب من بيانات فعلية + هدف أسبوعي + اقتراح مراجعة.
     * لا توجد لوحات ترتيب علنية ولا معاقبة على الانقطاع.
     */
    public function achievements()
    {
        $student = auth()->user();

        // ===== إحصاءات حقيقية =====
        $hwDone = HomeworkSubmission::where('student_id', $student->id)->count();
        $hwGraded = HomeworkSubmission::where('student_id', $student->id)->where('status', 'graded')->count();
        $examsTaken = Degree::where('student_id', $student->id)->distinct('quizze_id')->count('quizze_id');
        $perfectScores = Degree::where('student_id', $student->id)
            ->where('abuse', '0')->where('score', '>=', 90)->count();
        $avg = (float) Degree::where('student_id', $student->id)->where('abuse', '0')->avg('score');

        // ===== الشارات (تُفتح بتحقيق شرط فعلي) =====
        $badges = [
            (object)['key'=>'first_hw','icon'=>'fa-flag-checkered','name'=>'أول واجب','desc'=>'سلّمت أول واجب لك',
                'unlocked'=>$hwDone >= 1, 'progress'=>min(100, $hwDone*100)],
            (object)['key'=>'hw5','icon'=>'fa-tasks','name'=>'مثابر','desc'=>'سلّمت 5 واجبات',
                'unlocked'=>$hwDone >= 5, 'progress'=>min(100, intval($hwDone/5*100))],
            (object)['key'=>'first_exam','icon'=>'fa-pen-alt','name'=>'أول اختبار','desc'=>'أديت أول اختبار',
                'unlocked'=>$examsTaken >= 1, 'progress'=>min(100, $examsTaken*100)],
            (object)['key'=>'exam3','icon'=>'fa-medal','name'=>'خبير اختبارات','desc'=>'أديت 3 اختبارات',
                'unlocked'=>$examsTaken >= 3, 'progress'=>min(100, intval($examsTaken/3*100))],
            (object)['key'=>'perfect','icon'=>'fa-star','name'=>'إجابة ممتازة','desc'=>'حققت درجة 90+ في اختبار',
                'unlocked'=>$perfectScores >= 1, 'progress'=>min(100, $perfectScores*100)],
            (object)['key'=>'avg70','icon'=>'fa-chart-line','name'=>'معدّل جيد','desc'=>'بلغ معدّلك 70+',
                'unlocked'=>$avg >= 70, 'progress'=>min(100, intval($avg/70*100))],
        ];
        $unlockedCount = collect($badges)->filter(fn($b) => $b->unlocked)->count();

        // ===== الهدف الأسبوعي: تسليم واجبات هذا الأسبوع =====
        $weekStart = now()->startOfWeek();
        $weekHwDone = HomeworkSubmission::where('student_id', $student->id)
            ->where('submitted_at', '>=', $weekStart)->count();
        $weekGoal = 3; // هدف: 3 واجبات/أو مراجعات هذا الأسبوع
        // مراجعات الدروس (online class) هذا الأسبوع كرصيد إضافي
        $weekReviews = online_class::where('Grade_id', $student->Grade_id)
            ->where('Classroom_id', $student->Classroom_id)
            ->where('start_at', '>=', $weekStart)->count();
        $weekTotal = $weekHwDone + min($weekReviews, 2); // نعتمد حتى مراجعتين بالأسبوع
        $weekPct = min(100, intval($weekTotal / $weekGoal * 100));

        // ===== اقتراح مراجعة: المادة الأضعف (أقل معدّل ودرجاتها < 70) =====
        $weakSubject = null;
        $bySubject = Degree::with('quizze.subject')
            ->where('student_id', $student->id)->where('abuse', '0')
            ->get()->filter(fn($d) => $d->quizze && $d->quizze->subject)
            ->groupBy(fn($d) => $d->quizze->subject->id);
        foreach ($bySubject as $sid => $grp) {
            $subjAvg = $grp->avg('score');
            if ($subjAvg < 70 && ($weakSubject === null || $subjAvg < $weakSubject->avg)) {
                $weakSubject = (object)[
                    'name' => $this->subjectName($grp->first()->quizze->subject),
                    'id'   => $sid,
                    'avg'  => round($subjAvg, 1),
                ];
            }
        }

        return view('pages.Students.dashboard.achievements', compact(
            'badges', 'unlockedCount', 'hwDone', 'examsTaken', 'perfectScores', 'avg',
            'weekTotal', 'weekGoal', 'weekPct', 'weakSubject'
        ));
    }

    /** صفحة «مساعدة»: دليل قصير لاستخدام المنصة. */
    public function help()
    {
        return view('pages.Students.dashboard.help');
    }

    /** تنزيل ملف من مكتبة الصف (للطلاب) — مقيّد بصف الطالب. */
    public function libraryDownload($filename)
    {
        $filename = basename($filename);
        if ($filename === '' || str_contains($filename, '/') || str_contains($filename, '\\')) {
            abort(400, 'طلب غير صالح');
        }
        $student = auth()->user();
        // التأكد أن الملف يخص صف الطالب فعلاً
        $exists = Library::where('Grade_id', $student->Grade_id)
            ->where('Classroom_id', $student->Classroom_id)
            ->where('file_name', $filename)->exists();
        if (!$exists) {
            abort(403, 'لا تملك صلاحية تنزيل هذا الملف');
        }
        $relative = 'attachments/library/' . $filename;
        if (!Storage::disk('upload_attachments')->exists($relative)) {
            abort(404, 'الملف غير موجود');
        }
        return Storage::disk('upload_attachments')->download($relative);
    }

    private function submissionLabel(string $status): string
    {
        return [
            'submitted'     => 'تم التسليم',
            'graded'        => 'تم التقييم',
            'needs_review'  => 'أُعيدت للمراجعة',
        ][$status] ?? $status;
    }
}
