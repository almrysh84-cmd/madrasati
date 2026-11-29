<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Feature 7 — خدمة تقارير PDF الجماعية.
 *
 * خدمة عامة تنتج تقارير قابلة للتخصيص لشعبة/طلاب:
 *  - 'transcript': كشف درجات طالب (يفوّض إلى TranscriptService).
 *  - 'attendance': تقرير حضور طالب.
 *  - 'grades_sheet': كشف درجات مبسّط.
 * كل تقرير صفحة واحدة، يُجمَّع في ZIP عند >50 صفحة.
 */
class BulkReportService
{
    /** أنواع التقارير المتاحة */
    public const TYPES = ['transcript', 'attendance', 'grades_sheet'];

    /**
     * توليد PDF تقرير لطالب واحد.
     * @return string  مسار الملف النسبي على قرص local
     */
    public function renderOne(string $type, int $studentId): string
    {
        $student = Student::with(['grade:id,Name', 'classroom:id,Name_Class', 'section:id,Name_Section'])->findOrFail($studentId);
        $data = match ($type) {
            'attendance'  => $this->attendanceData($student),
            'grades_sheet'=> $this->gradesData($student),
            default       => ['student' => $student, 'grades' => StudentGrade::with('subject:id,name')->where('student_id', $studentId)->get()],
        };
        $view = "pages.reports.{$type}-pdf";
        $hash = md5("report_{$type}_{$studentId}_" . now()->format('YmdH'));
        $filename = "reports/{$type}/{$hash}.pdf";
        $disk = \Storage::disk('local');
        if (!$disk->exists($filename)) {
            $pdf = Pdf::loadView($view, $data)->setOption('isRTL', true);
            $disk->put($filename, $pdf->output());
        }
        return $filename;
    }

    private function attendanceData(Student $student): array
    {
        $rows = Attendance::where('student_id', $student->id)->latest()->limit(60)->get();
        return ['student' => $student, 'rows' => $rows];
    }

    private function gradesData(Student $student): array
    {
        return ['student' => $student, 'grades' => StudentGrade::with('subject:id,name')->where('student_id', $studentId = $student->id)->get()];
    }

    /** قائمة طلاب شعبة */
    public function studentsForSection(int $sectionId): Collection
    {
        return Student::where('section_id', $sectionId)->orderBy('name')->pluck('id');
    }
}
