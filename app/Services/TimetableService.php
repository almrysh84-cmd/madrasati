<?php

namespace App\Services;

use App\Models\Timetable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Feature 3 — خدمة جدول الحصص.
 *
 * المسؤوليات:
 *  - إسناد حصة مع منع التعارض اللحظي (معلم مزدوج، قاعة محجوزة، مادة مكررة يومياً).
 *  - بناء grid (أيام × فترات) لشعبة/معلم.
 *  - طباعة PDF لشعبة/معلم + دعم حصص مزدوجة.
 *
 * معايير القبول: سهل (drag&drop + fallback نقر)، مرن (فترات لكل مرحلة)، سريع (تحقق لحظي).
 */
class TimetableService
{
    /** الأيام الدراسية (السبت→الجمعة) */
    public const DAYS = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    /**
     * فحص التعارض اللحظي قبل الإسناد.
     * @return array ['ok'=>bool, 'conflicts'=>[['type'=>...,'detail'=>...], ...]]
     */
    public function checkConflicts(array $data, ?int $excludeId = null): array
    {
        $conflicts = [];
        $q = Timetable::query()
            ->where('day', $data['day'])
            ->where('period_id', $data['period_id'])
            ->when($excludeId, fn($b) => $b->where('id', '!=', $excludeId));

        // 1) معلم مزدوج في نفس الفترة/اليوم عبر الشعب
        $teacherClash = (clone $q)->where('teacher_id', $data['teacher_id'])->exists();
        if ($teacherClash) {
            $conflicts[] = ['type' => 'teacher', 'detail' => 'المعلم مُسند لحصة أخرى في نفس الفترة واليوم'];
        }

        // 2) قاعة محجوزة (إن حُدِّدت)
        if (!empty($data['room'])) {
            $roomClash = (clone $q)->where('room', $data['room'])->exists();
            if ($roomClash) {
                $conflicts[] = ['type' => 'room', 'detail' => "القاعة {$data['room']} محجوزة في هذه الفترة"];
            }
        }

        // 3) مادة مكررة يومياً لنفس الشعبة (أكثر من حصة لنفس المادة في نفس اليوم)
        $subjectCount = Timetable::where('section_id', $data['section_id'])
            ->where('day', $data['day'])
            ->where('subject_id', $data['subject_id'])
            ->when($excludeId, fn($b) => $b->where('id', '!=', $excludeId))
            ->count();
        if ($subjectCount >= 1) {
            $conflicts[] = ['type' => 'subject_duplicate', 'detail' => 'المادة مُجدوَلة مسبقاً لنفس الشعبة في هذا اليوم'];
        }

        return ['ok' => empty($conflicts), 'conflicts' => $conflicts];
    }

    /**
     * إسناد حصة (مع منع التعارض). يعيد [ok, timetable|null, conflicts].
     */
    public function assign(array $data): array
    {
        $check = $this->checkConflicts($data);
        if (!$check['ok']) {
            return [false, null, $check['conflicts']];
        }
        $tt = DB::transaction(fn() => Timetable::create($data));
        Log::info("Timetable: assigned slot section={$data['section_id']} day={$data['day']} period={$data['period_id']}");
        return [true, $tt, []];
    }

    /**
     * grid لشعبة: [day][period_id] => Timetable|null.
     */
    public function gridForSection(int $sectionId, ?string $academicYear = null): array
    {
        $rows = Timetable::with(['subject', 'teacher', 'period'])
            ->where('section_id', $sectionId)
            ->when($academicYear, fn($q) => $q->where('academic_year', $academicYear))
            ->get();
        $grid = [];
        foreach (self::DAYS as $day) {
            $grid[$day] = [];
        }
        foreach ($rows as $r) {
            $grid[$r->day][$r->period_id] = $r;
        }
        return $grid;
    }
}
