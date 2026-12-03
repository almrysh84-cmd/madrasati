<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Promotion;
use App\Models\Student;
use App\Models\StudentGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 10 — خدمة الترقية التلقائية للفصول (نهاية العام).
 *
 * المنطق:
 *  - نجح (المعدّل ≥ 50) → الصف التالي.
 *  - رسب (< 50) → إعادة (بقرار مدير، افتراضياً إعادة).
 *  - خريج (آخر صف) → status=graduated + أرشيف.
 *
 * معايير القبول: سهل (wizard 4 خطوات + معاينة)، مرن (قرار يدوي لكل طالب)،
 * سريع (transaction + chunk، 1000 طالب < 15s).
 */
class PromotionService
{
    public const PASS_MARK = 50;

    /**
     * معاينة قابلة للتعديل قبل التنفيذ.
     * @return Collection  [['student_id','name','gpa','decision'=>'promote|repeat|graduate']]
     */
    public function preview(int $gradeFromId): Collection
    {
        $students = Student::where('Grade_id', $gradeFromId)->select('id', 'name', 'Grade_id')->get();
        $lastGradeId = Grade::max('id');

        $gpas = StudentGrade::whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, AVG(score) as gpa')
            ->groupBy('student_id')->pluck('gpa', 'student_id');

        return $students->map(function ($s) use ($gpas, $gradeFromId, $lastGradeId) {
            $gpa = isset($gpas[$s->id]) ? round((float) $gpas[$s->id], 1) : null;
            $decision = $s->Grade_id >= $lastGradeId ? 'graduate'
                : ($gpa !== null && $gpa >= self::PASS_MARK ? 'promote' : 'repeat');
            return ['student_id' => $s->id, 'name' => $s->name, 'gpa' => $gpa, 'decision' => $decision];
        });
    }

    /**
     * تنفيذ الترقية (transaction + chunk). يعيد إحصاءات.
     * @param array $decisions  [student_id => 'promote'|'repeat'|'graduate']
     */
    public function execute(int $fromYearId, int $toYearId, array $decisions): array
    {
        $stats = ['promoted' => 0, 'repeated' => 0, 'graduated' => 0];
        $nextGradeMap = Grade::orderBy('id')->pluck('id'); // ترتيب المراحل

        collect($decisions)->chunk(500)->each(function ($chunk) use (&$stats, $nextGradeMap, $fromYearId, $toYearId) {
            DB::transaction(function () use ($chunk, &$stats, $nextGradeMap, $fromYearId, $toYearId) {
                foreach ($chunk as $studentId => $decision) {
                    $student = Student::find($studentId);
                    if (!$student) { continue; }
                    Promotion::create([
                        'student_id' => $student->id,
                        'from_grade' => $student->Grade_id,
                        'to_grade' => $decision === 'promote' ? $this->nextGrade($student->Grade_id, $nextGradeMap) : $student->Grade_id,
                        'from_year' => AcademicYear::find($fromYearId)?->name,
                        'to_year' => AcademicYear::find($toYearId)?->name,
                        'academic_year_id' => $toYearId,
                    ]);
                    if ($decision === 'promote') {
                        $student->update(['Grade_id' => $this->nextGrade($student->Grade_id, $nextGradeMap)]);
                        $stats['promoted']++;
                    } elseif ($decision === 'graduate') {
                        $student->update(['academic_year' => 'graduated']);
                        $stats['graduated']++;
                    } else {
                        $stats['repeated']++;
                    }
                }
            });
        });

        AcademicYear::find($toYearId)?->markCurrent();
        return $stats;
    }

    private function nextGrade(int $current, Collection $grades): int
    {
        $idx = $grades->search($current);
        return $idx !== false && $idx + 1 < $grades->count() ? $grades[$idx + 1] : $current;
    }

    /** تقرير PDF بنتيجة الترقية */
    public function reportPdf(array $stats, int $toYearId): string
    {
        $year = AcademicYear::find($toYearId);
        $filename = "reports/promotion_{$toYearId}_" . now()->format('Ymd_His') . '.pdf';
        $disk = Storage::disk('local'); $disk->makeDirectory('reports');
        $pdf = Pdf::loadView('pages.promotion.report-pdf', compact('stats', 'year'))->setOption('isRTL', true);
        $disk->put($filename, $pdf->output());
        return $filename;
    }
}
