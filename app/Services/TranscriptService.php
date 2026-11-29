<?php

namespace App\Services;

use App\Models\Degree;
use App\Models\Student;
use App\Models\StudentGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 6 — سجل الدرجات التراكمي (Transcript).
 *
 * النظام اليمني: الدرجة من 100، النجاح ≥ 50.
 * المسؤوليات:
 *  - حساب المعدّل التراكمي + ترتيب الطالب في شعبته.
 *  - PDF رسمي عربي (قابل للتخصيص: شعار/توقيعات).
 *  - تخزين PDF بـ hash لتسريع الطلبات المتكررة (Feature 13).
 */
class TranscriptService
{
    /** تقدير يمني حسب الدرجة من 100 */
    public static function gradeText(float $score): string
    {
        return match (true) {
            $score >= 90 => 'ممتاز',
            $score >= 80 => 'جيد جداً',
            $score >= 70 => 'جيد',
            $score >= 60 => 'مقبول',
            $score >= 50 => 'مقبول',
            default      => 'ضعيف',
        };
    }

    /** معدّل الطالب من درجاته (StudentGrade) — من 100 */
    public function gpa(int $studentId): ?float
    {
        $avg = StudentGrade::where('student_id', $studentId)->avg('score');
        return $avg !== null ? round((float) $avg, 2) : null;
    }

    /**
     * ترتيب الطالب في شعبته حسب المعدّل.
     * @return array ['rank'=>int, 'total_students'=>int]
     */
    public function rankInSection(int $studentId): array
    {
        $student = Student::select('id', 'section_id')->findOrFail($studentId);
        $ranks = StudentGrade::join('students', 'students.id', '=', 'student_grades.student_id')
            ->where('students.section_id', $student->section_id)
            ->selectRaw('student_grades.student_id, AVG(student_grades.score) as avg_score')
            ->groupBy('student_grades.student_id')
            ->orderByDesc('avg_score')
            ->get();
        $total = $ranks->count();
        $pos = $ranks->search(fn($r) => (int) $r->student_id === $studentId);
        return ['rank' => $pos === false ? null : $pos + 1, 'total_students' => $total];
    }

    /** بيانات Transcript كاملة */
    public function build(int $studentId): array
    {
        $student = Student::with(['grade:id,Name', 'classroom:id,Name_Class', 'section:id,Name_Section'])->findOrFail($studentId);
        $grades = StudentGrade::with('subject:id,name')->where('student_id', $studentId)->get();
        $gpa = $this->gpa($studentId);
        $rank = $this->rankInSection($studentId);
        return compact('student', 'grades', 'gpa', 'rank');
    }

    /** PDF رسمي عربي (يُخزَّن بـ hash) — جاهز < 2s */
    public function generatePdf(int $studentId, array $opts = []): string
    {
        $data = $this->build($studentId);
        $hash = md5("transcript_{$studentId}_" . $data['grades']->max('updated_at') . '_' . md5(json_encode($opts)));
        $filename = "transcripts/{$hash}.pdf";
        $disk = Storage::disk('local');
        if (!$disk->exists($filename)) {
            $pdf = Pdf::loadView('pages.transcripts.transcript-pdf', $data + [
                'logo' => $opts['logo'] ?? null,
                'signatures' => $opts['signatures'] ?? ['مدير المدرسة', 'المرشد الأكاديمي'],
                'schoolName' => $opts['schoolName'] ?? config('app.name'),
            ])->setOption('isRTL', true);
            $disk->put($filename, $pdf->output());
        }
        return $filename;
    }
}
