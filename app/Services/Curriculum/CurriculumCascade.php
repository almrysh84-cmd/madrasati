<?php

namespace App\Services\Curriculum;

use App\Models\CurriculumSubject;
use Illuminate\Support\Facades\DB;

/**
 * Feature 14 — منطق العرض المتدرج (Cascade) لإسناد المعلم وتسجيل الطالب.
 *
 * التسلسل الإجباري: العام ← الفصل ← المرحلة ← الصف/القسم ← (الشعبة) ← المواد.
 *
 * قواعد:
 *  - عرض فقط المواد الموجودة في curriculum_items المطابقة و is_active=true.
 *  - لا تعرض مواد المدرسة كلها، ولا مواد صف/فصل/مدرسة أخرى.
 *  - التحقق على مستوى الخادم عند محاولة الحفظ (validateAssignment).
 */
final class CurriculumCascade
{
    /**
     * المواد النشطة المطابقة لـ (tenant, year, term, grade, track).
     * تُرجع Collection من CurriculumSubject مرتبة باسم المادة.
     */
    public function subjectsFor(
        int $tenantId,
        int $yearId,
        int $termId,
        int $gradeId,
        ?int $trackId = null,
        bool $includeInactive = false,
    ): \Illuminate\Support\Collection {
        $q = DB::table('curriculum_items')
            ->join('curriculum_subjects', 'curriculum_subjects.id', '=', 'curriculum_items.subject_id')
            ->where('curriculum_items.tenant_id', $tenantId)
            ->where('curriculum_items.academic_year_id', $yearId)
            ->where('curriculum_items.term_id', $termId)
            ->where('curriculum_items.grade_id', $gradeId)
            ->when($trackId, fn($q) => $q->where('curriculum_items.track_id', $trackId))
            ->when(! $trackId, fn($q) => $q->whereNull('curriculum_items.track_id'))
            ->where('curriculum_subjects.is_active', true)
            ->select('curriculum_subjects.id', 'curriculum_subjects.name', 'curriculum_subjects.code');

        if (! $includeInactive) {
            $q->where('curriculum_items.is_active', true);
        }
        return $q->orderBy('curriculum_subjects.name')->get();
    }

    /**
     * تحقق خادمي: هل المادة مخصصة فعلاً لهذا (tenant, year, term, grade, track)؟
     * يُرفض أي إسناد لمادة غير مطابقة.
     */
    public function validateAssignment(
        int $tenantId,
        int $yearId,
        int $termId,
        int $gradeId,
        ?int $trackId,
        int $subjectId,
    ): bool {
        return DB::table('curriculum_items')
            ->where('tenant_id', $tenantId)
            ->where('academic_year_id', $yearId)
            ->where('term_id', $termId)
            ->where('grade_id', $gradeId)
            ->when($trackId, fn($q) => $q->where('track_id', $trackId))
            ->when(! $trackId, fn($q) => $q->whereNull('track_id'))
            ->where('subject_id', $subjectId)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * تسجيل الطالب: مواد الطالب تُستنتج تلقائياً من curriculum_items المطابقة
     * لصفه وفصله (العام الحالي). المواد الاختيارية تُعرض من مجموعة صفه وفصله.
     */
    public function subjectsForStudent(int $tenantId, int $yearId, int $gradeId, ?int $trackId, int $termId): \Illuminate\Support\Collection
    {
        return $this->subjectsFor($tenantId, $yearId, $termId, $gradeId, $trackId, false);
    }
}
