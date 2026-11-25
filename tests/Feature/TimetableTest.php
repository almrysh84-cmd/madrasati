<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Services\TimetableService;
use Tests\TestCase;

/**
 * Feature 3 — اختبارات جدول الحصص (كشف التعارض اللحظي + grid).
 */
class TimetableTest extends TestCase
{
    private function seedRefs(): array
    {
        $period = Period::firstOrCreate(['number' => 1], ['name_ar' => 'حصة 1', 'start_time' => '07:30', 'end_time' => '08:10', 'is_break' => false]);
        $subject = Subject::firstOrCreate(['Name' => 'رياضيات'], ['Grade_id' => 1, 'Classroom_id' => 1]);
        $teacher = Teacher::firstOrCreate(['Name' => 'أستاذ اختبار'], ['Email' => 'tt_' . uniqid() . '@madrasati.app']);
        return [$period->id, $subject->id, $teacher->id];
    }

    public function test_period_can_be_created(): void
    {
        $p = Period::create(['number' => 99, 'name_ar' => 'اختبار', 'start_time' => '12:00', 'end_time' => '12:40', 'is_break' => false]);
        $this->assertDatabaseHas('periods', ['id' => $p->id]);
    }

    public function test_conflict_detection_blocks_teacher_double_booking(): void
    {
        [$periodId, $subjectId, $teacherId] = $this->seedRefs();
        $svc = app(TimetableService::class);

        [$ok1, , ] = $svc->assign([
            'section_id' => 1, 'period_id' => $periodId, 'subject_id' => $subjectId,
            'teacher_id' => $teacherId, 'day' => 'saturday', 'Grade_id' => null, 'Classroom_id' => null,
        ]);
        $this->assertTrue($ok1, 'first assignment ok');

        // نفس المعلم، نفس الفترة/اليوم، شعبة أخرى → يجب أن يُحجَب
        [$ok2, $tt2, $conflicts] = $svc->assign([
            'section_id' => 2, 'period_id' => $periodId, 'subject_id' => $subjectId,
            'teacher_id' => $teacherId, 'day' => 'saturday', 'Grade_id' => null, 'Classroom_id' => null,
        ]);
        $this->assertFalse($ok2, 'teacher double-booking must be blocked');
        $this->assertNotEmpty($conflicts);
        $this->assertNull($tt2);
    }

    public function test_grid_for_section_maps_slots(): void
    {
        [$periodId, $subjectId, $teacherId] = $this->seedRefs();
        $svc = app(TimetableService::class);
        $svc->assign(['section_id' => 1, 'period_id' => $periodId, 'subject_id' => $subjectId,
            'teacher_id' => $teacherId, 'day' => 'monday', 'Grade_id' => null, 'Classroom_id' => null]);
        $grid = $svc->gridForSection(1);
        $this->assertNotNull($grid['monday'][$periodId] ?? null, 'slot should appear in grid');
        $this->assertNull($grid['friday'][$periodId] ?? null, 'empty slot is null');
    }
}
