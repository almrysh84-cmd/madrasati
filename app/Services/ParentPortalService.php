<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\FeeAssignment;
use App\Models\My_Parent;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Feature 4 — خدمة بوابة ولي الأمر.
 *
 * تجمع بيانات كل الأبناء (درجات/حضور/رسوم/مخالفات) في استعلامات مُحسَّنة (لا N+1).
 * معايير القبول: سهل (لوحة موحدة موبايل أولاً)، سريع (< 500ms على 3G).
 */
class ParentPortalService
{
    /** كل الأبناء مع علاقاتهم في استعلامات محدودة */
    public function children(int $parentId): Collection
    {
        return Student::with(['grade:id,Name', 'classroom:id,Name_Class', 'section:id,Name_Section'])
            ->where('parent_id', $parentId)
            ->select(['id', 'name', 'Grade_id', 'Classroom_id', 'section_id', 'parent_id', 'email'])
            ->get();
    }

    /** ملخّص لكل ابن: معدّل الدرجات، آخر حضور، الرسوم المستحقة، عدد المخالفات — بلا N+1 */
    public function dashboard(int $parentId): array
    {
        $children = $this->children($parentId);
        $childIds = $children->pluck('id');

        // استعلامات مجمَّعة بالـ whereIn (لا حلقة لكل طالب)
        $gradesAvg = StudentGrade::whereIn('student_id', $childIds)
            ->selectRaw('student_id, AVG(score) as avg_score')
            ->groupBy('student_id')->pluck('avg_score', 'student_id');

        $feesDue = FeeAssignment::whereIn('student_id', $childIds)
            ->selectRaw('student_id, SUM(amount - paid_amount) as due')
            ->groupBy('student_id')->pluck('due', 'student_id');

        $violCount = Violation::whereIn('student_id', $childIds)
            ->selectRaw('student_id, COUNT(*) as cnt')
            ->whereMonth('occurred_on', now()->month)
            ->groupBy('student_id')->pluck('cnt', 'student_id');

        $attendanceSummary = Attendance::whereIn('student_id', $childIds)
            ->selectRaw('student_id,
                SUM(CASE WHEN attendence_status = true THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN attendence_status = false THEN 1 ELSE 0 END) as absent')
            ->groupBy('student_id')->get()->keyBy('student_id');

        return $children->map(function ($child) use ($gradesAvg, $feesDue, $violCount, $attendanceSummary) {
            $att = $attendanceSummary->get($child->id);
            return [
                'id'        => $child->id,
                'name'      => $child->name,
                'grade'     => $child->grade?->Name,
                'classroom' => $child->classroom?->Name_Class,
                'gpa'       => isset($gradesAvg[$child->id]) ? round($gradesAvg[$child->id], 1) : null,
                'fees_due'  => (float) ($feesDue[$child->id] ?? 0),
                'violations' => (int) ($violCount[$child->id] ?? 0),
                'present'   => $att?->present ?? 0,
                'absent'    => $att?->absent ?? 0,
            ];
        })->toArray();
    }
}
