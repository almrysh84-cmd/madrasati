<?php

namespace App\Services;

use App\Models\Timetable;
use App\Models\Student;
use App\Models\Teacher;
use App\Notifications\TimetableUpdatedNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Feature 3 — خدمة جدول الحصص.
 *
 * المسؤوليات:
 *  - إسناد حصة مع منع التعارض اللحظي (معلم مزدوج، قاعة محجوزة، مادة مكررة يومياً).
 *  - بناء grid (أيام × فترات) لشعبة/معلم.
 *  - قواعد اليوم الدراسي: الأحد→الأربعاء 6 حصص، الخميس 5 حصص، الجمعة والسبت إجازة.
 *  - إشعار الطلاب والمعلمين عند إضافة/تعديل الجدول.
 */
class TimetableService
{
    /** أيام الدراسة فقط — الجمعة والسبت إجازة (تخزين بالعربية كما يقرأها لوحة الطالب) */
    public const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس'];

    /** أسماء إنجليزية قديمة → عربية (لتوافق الصفوف المخزّنة سابقاً) */
    public const LEGACY_DAYS = [
        'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
        'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
    ];

    /** اليوم الذي تُختصر حصصه */
    public const SHORT_DAY = 'الخميس';

    /** عدد الحصص المسموح: 6 يومياً، 5 يوم الخميس */
    public const MAX_PERIODS = 6;
    public const SHORT_DAY_MAX = 5;

    /** مهلة كتم الإشعارات لكل شعبة (دقائق) حتى لا يُغرق مركز الإشعارات أثناء البناء */
    public const NOTIFY_THROTTLE_MINUTES = 10;

    /**
     * فحص التعارض اللحظي قبل الإسناد.
     * @return array ['ok'=>bool, 'conflicts'=>[['type'=>...,'detail'=>...], ...]]
     */
    public function checkConflicts(array $data, ?int $excludeId = null): array
    {
        $conflicts = [];

        // 0) قاعدة اليوم الدراسي: الجمعة/السبت إجازة، والخميس 5 حصص فقط
        $period = \App\Models\Period::find($data['period_id'] ?? null);
        if ($period && !$period->is_break) {
            $teachingIndex = \App\Models\Period::where('is_break', false)
                ->where('number', '<=', $period->number)->count();
            if ($teachingIndex > self::MAX_PERIODS) {
                $conflicts[] = ['type' => 'day_rule', 'detail' => 'الحد الأقصى ' . self::MAX_PERIODS . ' حصص في اليوم الدراسي'];
            }
            if ($data['day'] === self::SHORT_DAY && $teachingIndex > self::SHORT_DAY_MAX) {
                $conflicts[] = ['type' => 'day_rule', 'detail' => 'الخميس ' . self::SHORT_DAY_MAX . ' حصص فقط'];
            }
        }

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
     * يوحّد الأيام الإنجليزية القديمة إلى العربية.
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
            $day = $r->day;
            if (!in_array($day, self::DAYS, true)) {
                $day = self::LEGACY_DAYS[strtolower($day)] ?? $day;
            }
            $grid[$day][$r->period_id] = $r;
        }
        return $grid;
    }

    /**
     * grid لمعلم: [day][period_id] => Timetable|null (حصصه في كل الشعب).
     */
    public function gridForTeacher(int $teacherId, ?string $academicYear = null): array
    {
        $rows = Timetable::with(['subject', 'teacher', 'period', 'section'])
            ->where('teacher_id', $teacherId)
            ->when($academicYear, fn($q) => $q->where('academic_year', $academicYear))
            ->get();
        $grid = [];
        foreach (self::DAYS as $day) {
            $grid[$day] = [];
        }
        foreach ($rows as $r) {
            $day = $r->day;
            if (!in_array($day, self::DAYS, true)) {
                $day = self::LEGACY_DAYS[strtolower($day)] ?? $day;
            }
            $grid[$day][$r->period_id] = $r;
        }
        return $grid;
    }

    /**
     * إشعار جميع طلاب الشعبة + كل المعلمين المُسندَين في جدولها.
     * مع كتم مؤقت (throttle) حتى لا يُغرق مركز الإشعارات أثناء بناء الجدول.
     *
     * @param int $sectionId
     * @param string $action 'created'|'updated'|'deleted'
     * @param bool $force تجاوز الكتم (زر النشر اليدوي)
     */
    public function notifySectionUpdate(int $sectionId, string $action = 'updated', bool $force = false): int
    {
        $cacheKey = "timetable_notify_{$sectionId}_{$action}";
        if (!$force && Cache::has($cacheKey)) {
            return 0;
        }

        $section = \App\Models\Section::find($sectionId);
        if (!$section) {
            return 0;
        }

        $className = trim(($section->My_classs?->getTranslation('Name_Class', 'ar') ?? '')
            . ' - ' . ($section->getTranslation('Name_Section', 'ar') ?? ''));

        // الطلاب: نفس الشعبة (نطاق tenant تلقائي عبر النموذج)
        $students = Student::query()
            ->where('Grade_id', $section->Grade_id)
            ->where('Classroom_id', $section->Class_id)
            ->where('section_id', $sectionId)
            ->get();

        // المعلمون: كل من له حصة في جدول هذه الشعبة
        $teacherIds = Timetable::where('section_id', $sectionId)->distinct()->pluck('teacher_id');
        $teachers = Teacher::whereIn('id', $teacherIds)->get();

        $count = 0;
        foreach ($students as $stu) {
            $stu->notify(new TimetableUpdatedNotification($action, $className));
            $count++;
        }
        foreach ($teachers as $t) {
            $t->notify(new TimetableUpdatedNotification($action, $className, true));
            $count++;
        }

        Cache::put($cacheKey, true, now()->addMinutes(self::NOTIFY_THROTTLE_MINUTES));
        Log::info("Timetable: notified {$count} users (section={$sectionId}, action={$action})");
        return $count;
    }
}
