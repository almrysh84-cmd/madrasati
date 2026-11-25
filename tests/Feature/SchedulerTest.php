<?php

namespace Tests\Feature;

use App\Models\ScheduledTaskRun;
use Tests\TestCase;

/**
 * Feature 11 — اختبارات الأتمتة (تسجيل التشغيل + التمكين + seed المهام).
 */
class SchedulerTest extends TestCase
{
    public function test_seeds_all_task_definitions(): void
    {
        ScheduledTaskRun::ensureSeeded();
        $names = ScheduledTaskRun::pluck('name')->all();
        $this->assertContains('fees.daily', $names);
        $this->assertContains('absence.daily', $names);
        $this->assertContains('report.weekly', $names);
        $this->assertContains('backup.monthly', $names);
        $this->assertContains('promotion.readiness', $names);
    }

    public function test_record_run_updates_status(): void
    {
        ScheduledTaskRun::ensureSeeded();
        ScheduledTaskRun::recordRun('report.weekly', 'success', null, 120);
        $row = ScheduledTaskRun::where('name', 'report.weekly')->first();
        $this->assertSame('success', $row->last_result);
        $this->assertSame(120, $row->last_duration_ms);
        $this->assertNotNull($row->last_run_at);
    }

    public function test_toggle_enable_disable(): void
    {
        ScheduledTaskRun::ensureSeeded();
        $row = ScheduledTaskRun::where('name', 'fees.daily')->first();
        $enabled = $row->enabled;
        $row->update(['enabled' => !$enabled]);
        $this->assertNotEquals($enabled, $row->fresh()->enabled);
    }
}
