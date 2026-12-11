<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Degree;
use App\Models\PromotionLog;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * خدمة الملف الأكاديمي الموحد للطالب.
 *
 * تجمع في استدعاء واحد كل ما تحتاجه صفحة «الملف الأكاديمي»:
 *  - البيانات الأساسية + الانتماء الحالي (صف/فصل/شعبة/سنة)
 *  - السجل الأكاديمي الزمني (انتقال الطالب بين الصفوف والسنوات) من promotion_logs
 *  - ملخص الحضور (حاضر/غائب/متأخر/مبرَّر) ونسبة الحضور
 *  - ملخص الدرجات لكل مادة + المعدل العام
 *  - المؤشرات المطلوبة للمتابعة (نسبة الحضور، المواد الراسبة)
 *
 * كل الاستعلامات تخضع لعزل tenant تلقائياً عبر نماذج BelongsToTenant.
 */
class StudentProfileService
{
    /**
     * بناء حزمة بيانات الملف الأكاديمي لطالب.
     * @return array{
     *   info: Student, enrollment: array, history: array,
     *   attendance: array, grades: array, followUp: array
     * }
     */
    public function profile(Student $student): array
    {
        $student->load(['gender', 'grade', 'classroom', 'section', 'Nationality', 'myparent', 'images']);

        $enrollment = [
            'grade_name'    => $student->grade?->getTranslation('Name', 'ar') ?? '—',
            'classroom'     => $student->classroom?->getTranslation('Name_Class', 'ar') ?? '—',
            'section'       => $student->section?->getTranslation('Name_Section', 'ar') ?? '—',
            'academic_year' => $student->academic_year ?? '—',
        ];

        // السجل الزمني: الترقيات + تسجيل التحقق الحالي كبداية
        $history = $this->academicHistory($student);

        // ملخص الحضور
        $attendance = $this->attendanceSummary($student);

        // ملخص الدرجات
        $grades = $this->gradesSummary($student);

        return [
            'info'       => $student,
            'enrollment' => $enrollment,
            'history'    => $history,
            'attendance' => $attendance,
            'grades'     => $grades,
            'followUp'   => $this->followUpFlags($student, $attendance, $grades),
        ];
    }

    /** السجل الأكاديمي الزمني: أحدث أولاً */
    public function academicHistory(Student $student): array
    {
        $rows = PromotionLog::with(['fromGrade', 'toGrade', 'fromClassroom', 'toClassroom', 'reviewer'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->get();

        $history = [];
        // البداية: التسجيل الحالي
        $history[] = [
            'year'       => $student->academic_year ?? '—',
            'grade'      => $student->grade?->getTranslation('Name', 'ar') ?? '—',
            'classroom'  => $student->classroom?->getTranslation('Name_Class', 'ar') ?? '—',
            'section'    => $student->section?->getTranslation('Name_Section', 'ar') ?? '—',
            'average'    => null,
            'status'     => 'current',
            'status_ar'  => 'الوضع الحالي',
            'reviewer'   => null,
            'date'       => null,
        ];
        foreach ($rows as $log) {
            $history[] = [
                'year'       => $log->academic_year_new ?? $log->academic_year,
                'grade'      => $log->toGrade?->getTranslation('Name', 'ar') ?? '—',
                'classroom'  => $log->toClassroom?->getTranslation('Name_Class', 'ar') ?? '—',
                'section'    => $log->toSection?->getTranslation('Name_Section', 'ar') ?? '—',
                'average'    => $log->overall_average,
                'status'     => $log->status,
                'status_ar'  => ['pending' => 'بانتظار الاعتماد', 'approved' => 'معتمد', 'rejected' => 'مرفوض'][$log->status] ?? $log->status,
                'reviewer'   => $log->reviewer?->name,
                'date'       => $log->reviewed_at ?? $log->created_at,
            ];
        }
        return $history;
    }

    /** ملخص الحضور للسنة الدراسية الحالية */
    public function attendanceSummary(Student $student): array
    {
        $base = Attendance::where('student_id', $student->id);
        $total = (clone $base)->count();
        if ($total === 0) {
            return ['total' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'rate' => null];
        }
        $present = (clone $base)->where('attendence_status', true)->where('is_late', false)->count();
        $late    = (clone $base)->where('attendence_status', true)->where('is_late', true)->count();
        $absent  = (clone $base)->where('attendence_status', false)->count();
        $excused = (clone $base)->where('attendence_status', false)->where('excuse_status', 'approved')->count();
        // نسبة الحضور: الحاضر + المتأخر (حضور غير تام) + المبرَّر (غياب مبرَّر) مقسومة على الكل
        $rate = round((($present + $late + $excused) / $total) * 100, 1);
        return compact('total', 'present', 'late', 'absent', 'excused', 'rate');
    }

    /** ملخص الدرجات لكل مادة + المعدل العام */
    public function gradesSummary(Student $student): array
    {
        // الدرجة عبر join مع quizzes للحصول على subject_id
        $rows = DB::table('degrees')
            ->join('quizzes', 'degrees.quizze_id', '=', 'quizzes.id')
            ->select('quizzes.subject_id', DB::raw('AVG(degrees.score) as avg_score'), DB::raw('SUM(degrees.score) as total'), DB::raw('COUNT(*) as count'))
            ->where('degrees.student_id', $student->id)
            ->groupBy('quizzes.subject_id')
            ->get();

        $subjects = [];
        $grandTotal = 0;
        $subjectCache = [];
        foreach ($rows as $r) {
            if (!isset($subjectCache[$r->subject_id])) {
                $subjectCache[$r->subject_id] = \App\Models\Subject::find($r->subject_id)?->getTranslation('name', 'ar') ?? 'مادة';
            }
            $subjects[] = [
                'subject' => $subjectCache[$r->subject_id],
                'avg'     => round($r->avg_score, 1),
                'total'   => round($r->total, 1),
                'count'   => $r->count,
            ];
            $grandTotal += $r->avg_score;
        }
        $overallAvg = $rows->count() > 0 ? round($grandTotal / $rows->count(), 1) : null;
        return ['subjects' => $subjects, 'overall' => $overallAvg, 'count' => $rows->count()];
    }

    /** مؤشرات المتابعة: حضور منخفض، مواد راسبة */
    public function followUpFlags(Student $student, ?array $attendance = null, ?array $grades = null): array
    {
        $attendance ??= $this->attendanceSummary($student);
        $grades ??= $this->gradesSummary($student);
        $flags = [];
        if ($attendance['rate'] !== null && $attendance['rate'] < 75) {
            $flags[] = ['type' => 'attendance', 'msg' => 'نسبة الحضور منخفضة (' . $attendance['rate'] . '%)'];
        }
        $failed = collect($grades['subjects'])->filter(fn($s) => $s['avg'] < 50)->count();
        if ($failed > 0) {
            $flags[] = ['type' => 'grades', 'msg' => "{$failed} مادة بمعدل دون النجاح"];
        }
        return $flags;
    }
}
