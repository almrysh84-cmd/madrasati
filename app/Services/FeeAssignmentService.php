<?php

namespace App\Services;

use App\Models\FeeAssignment;
use App\Models\FeeType;
use App\Models\Payment;
use App\Models\Student;
use App\Notifications\ParentFeeStatementNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Feature 1 — خدمة الرسوم المتقدمة.
 *
 * المسؤوليات:
 *  - توليد استحقاقات دفعةً واحدة لشعبة (DB::transaction + chunk(500)) — < 3s لـ 500 استحقاق.
 *  - تسجيل دفعات جزئية مع تحديث الحالة تلقائياً (unpaid/partial/paid).
 *  - توليد كشف حساب طالب PDF عربي + إشعار ولي الأمر.
 *
 * معايير القبول: سهل (نقرة واحدة)، مرن (أنواع من الواجهة)، سريع (< 3s/500).
 */
class FeeAssignmentService
{
    /**
     * توليد استحقاقات نوع رسوم لطلاب شعبة/فصل/مرحلة.
     *
     * @param int   $feeTypeId
     * @param array $scope  ['Grade_id'=>..,'Classroom_id'=>..,'section_id'=>..]
     * @param array $opts   ['academic_year','term','month','due_date']
     * @return array  ['created'=>int,'skipped'=>int]
     */
    public function generateForSection(int $feeTypeId, array $scope, array $opts = []): array
    {
        $feeType = FeeType::findOrFail($feeTypeId);
        $academicYear = $opts['academic_year'] ?? date('Y') . '/' . (date('Y') + 1);
        $term = $opts['term'] ?? null;
        $month = $opts['month'] ?? ($feeType->frequency === 'monthly' ? date('Y-m') : null);
        $dueDate = $opts['due_date'] ?? null;

        // قائمة الطلاب المعزولة بـ tenant (عبر BelongsToTenant scope)
        $students = Student::query()
            ->when($scope['Grade_id'] ?? null, fn($q, $v) => $q->where('Grade_id', $v))
            ->when($scope['Classroom_id'] ?? null, fn($q, $v) => $q->where('Classroom_id', $v))
            ->when($scope['section_id'] ?? null, fn($q, $v) => $q->where('section_id', $v))
            ->select('id', 'Grade_id', 'Classroom_id', 'section_id', 'parent_id')
            ->get();

        $created = 0;
        $skipped = 0;

        // كل دفعة في transaction مستقل (قاعدة 8) + chunk(500)
        $students->chunk(500)->each(function ($chunk) use (
            $feeType, $academicYear, $term, $month, $dueDate, &$created, &$skipped
        ) {
            DB::transaction(function () use ($chunk, $feeType, $academicYear, $term, $month, $dueDate, &$created, &$skipped) {
                foreach ($chunk as $student) {
                    // تجنّب التكرار: إذا وُجد استحقاق لنفس النوع/الطالب/الفصل/الشهر نتجاهله
                    $exists = FeeAssignment::where('fee_type_id', $feeType->id)
                        ->where('student_id', $student->id)
                        ->where('academic_year', $academicYear)
                        ->where('term', $term)
                        ->where('month', $month)
                        ->exists();
                    if ($exists) {
                        $skipped++;
                        continue;
                    }
                    FeeAssignment::create([
                        'fee_type_id'   => $feeType->id,
                        'student_id'    => $student->id,
                        'Grade_id'      => $student->Grade_id,
                        'Classroom_id'  => $student->Classroom_id,
                        'section_id'    => $student->section_id,
                        'academic_year' => $academicYear,
                        'term'          => $term,
                        'month'         => $month,
                        'amount'        => $feeType->amount,
                        'paid_amount'   => 0,
                        'status'        => 'unpaid',
                        'due_date'      => $dueDate,
                    ]);
                    $created++;
                }
            });
        });

        Log::info("FeeAssignment: generated {$created} (skipped {$skipped}) for fee_type {$feeTypeId}");
        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * تسجيل دفعة (جزئية أو كاملة) على استحقاق + تحديث الحالة تلقائياً.
     */
    public function recordPayment(int $assignmentId, float $amount, string $method = 'cash', ?string $note = null): Payment
    {
        return DB::transaction(function () use ($assignmentId, $amount, $method, $note) {
            $assignment = FeeAssignment::lockForUpdate()->findOrFail($assignmentId);
            $payment = Payment::create([
                'fee_assignment_id' => $assignment->id,
                'student_id'        => $assignment->student_id,
                'amount'            => $amount,
                'method'            => $method,
                'status'            => 'completed',
                'paid_at'           => now(),
                'notes'             => $note,
            ]);
            $assignment->paid_amount = (float) $assignment->paid_amount + $amount;
            $assignment->recalcStatus();
            return $payment;
        });
    }

    /**
     * كشف حساب طالب PDF عربي + إشعار ولي الأمر.
     * يُخزَّن بـ hash الاسم لتسريع الطلبات المتكررة (Feature 13 — cache).
     */
    public function generateStatementPdf(int $studentId): string
    {
        $student = Student::with(['grade', 'classroom', 'section'])->findOrFail($studentId);
        $assignments = FeeAssignment::with('feeType')
            ->where('student_id', $studentId)
            ->orderByDesc('created_at')
            ->get();

        $hash = md5("statement_{$studentId}_" . $assignments->max('updated_at'));
        $filename = "statements/{$hash}.pdf";
        $disk = \Storage::disk('local');

        if (!$disk->exists($filename)) {
            $pdf = Pdf::loadView('pages.fees.statement-pdf', compact('student', 'assignments'))
                ->setOption('isRTL', true);
            $disk->put($filename, $pdf->output());
        }

        // إشعار ولي الأمر
        if ($student->parent_id) {
            $parent = \App\Models\My_Parent::find($student->parent_id);
            if ($parent) {
                $parent->notify(new ParentFeeStatementNotification($student, $assignments));
            }
        }
        return $filename;
    }
}
