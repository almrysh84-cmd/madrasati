<?php

namespace App\Services;

use App\Models\My_Parent;
use App\Models\Student;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Notifications\ParentViolationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Feature 2 — خدمة الانضباط والسلوك.
 *
 * المسؤوليات:
 *  - تسجيل مخالفة في خطوات قليلة (3 نقرات من صفحة الطالب).
 *  - إشعار ولي الأمر تلقائياً عند severity=high.
 *  - تقرير شهري PDF + لوحة أكثر 10 طلاب مخالفات.
 *
 * معايير القبول: سهل (بحث فوري + 3 نقرات)، مرن (أنواع من الواجهة)، سريع.
 */
class ViolationService
{
    /**
     * تسجيل مخالفة + إشعار تلقائي عند الخطورة العالية.
     *
     * @return Violation
     */
    public function record(array $data): Violation
    {
        return DB::transaction(function () use ($data) {
            $type = ViolationType::findOrFail($data['violation_type_id']);
            $student = Student::select('id', 'Grade_id', 'Classroom_id', 'section_id', 'parent_id', 'name')
                ->findOrFail($data['student_id']);

            $violation = Violation::create([
                'violation_type_id' => $type->id,
                'student_id'        => $student->id,
                'Grade_id'          => $student->Grade_id,
                'Classroom_id'      => $student->Classroom_id,
                'section_id'        => $student->section_id,
                'severity'          => $data['severity'] ?? $type->severity,
                'points'            => $data['points'] ?? $type->default_points,
                'action_taken_ar'   => $data['action_taken_ar'] ?? $type->default_action_ar,
                'note'              => $data['note'] ?? null,
                'occurred_on'       => $data['occurred_on'] ?? now(),
                'reported_by'       => $data['reported_by'] ?? null,
                'reported_by_type'  => $data['reported_by_type'] ?? 'teacher',
                'parent_notified'   => false,
            ]);

            // إشعار ولي الأمر تلقائياً عند الخطورة العالية (Feature 2)
            if ($violation->severity === 'high' && $student->parent_id) {
                $parent = My_Parent::find($student->parent_id);
                if ($parent) {
                    $parent->notify(new ParentViolationNotification($violation));
                    $violation->update(['parent_notified' => true]);
                    Log::info("Violation: parent notified for violation {$violation->id}");
                }
            }
            return $violation;
        });
    }

    /**
     * لوحة أكثر 10 طلاب مخالفات خلال شهر (أو نطاق تاريخي).
     *
     * @param string|null $month  'YYYY-MM'
     * @return array [['student_id','name','total','count'], ...]
     */
    public function topViolators(int $limit = 10, ?string $month = null): array
    {
        $month = $month ?? now()->format('Y-m');
        return Violation::join('students', 'students.id', '=', 'violations.student_id')
            ->selectRaw('violations.student_id, students.name as name, SUM(violations.points) as total, COUNT(*) as count')
            ->whereYear('violations.occurred_on', substr($month, 0, 4))
            ->whereMonth('violations.occurred_on', substr($month, 5, 2))
            ->groupBy('violations.student_id', 'students.name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn($r) => ['student_id' => $r->student_id, 'name' => $r->name, 'total' => (int) $r->total, 'count' => $r->count])
            ->toArray();
    }

    /**
     * تقرير شهري PDF للمخالفات (لإدارة/شعبة).
     */
    public function monthlyReportPdf(?int $sectionId = null, ?string $month = null): string
    {
        $month = $month ?? now()->format('Y-m');
        $rows = Violation::with(['type', 'student'])
            ->whereYear('occurred_on', substr($month, 0, 4))
            ->whereMonth('occurred_on', substr($month, 5, 2))
            ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
            ->orderBy('occurred_on')
            ->get();
        $top = $this->topViolators(10, $month);

        $hash = md5("violations_report_{$sectionId}_{$month}_" . $rows->max('updated_at'));
        $filename = "reports/violations_{$hash}.pdf";
        $disk = \Storage::disk('local');
        if (!$disk->exists($filename)) {
            $pdf = Pdf::loadView('pages.violations.report-pdf', compact('rows', 'top', 'month', 'sectionId'))
                ->setOption('isRTL', true);
            $disk->put($filename, $pdf->output());
        }
        return $filename;
    }
}
