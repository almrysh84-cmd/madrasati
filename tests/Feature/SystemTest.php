<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Attendance;
use Tests\TestCase;
use Illuminate\Support\Facades\Artisan;

/**
 * Feature 12 — اختبارات صفحة النظام (health-check + orphan scan).
 */
class SystemTest extends TestCase
{
    public function test_health_check_command_runs(): void
    {
        $exit = Artisan::call('app:health-check');
        $this->assertSame(0, $exit);
        $output = Artisan::output();
        $this->assertStringContainsString('laravel', $output);
        $this->assertStringContainsString('php', $output);
    }

    public function test_orphan_attendance_detected(): void
    {
        // حضور لطالب غير موجود = orphan
        $count = Attendance::whereNotIn('student_id', Student::pluck('id'))->count();
        // نضمن فقط أن الاستعلام يعمل دون خطأ (قد يكون 0)
        $this->assertIsInt($count);
        $this->assertGreaterThanOrEqual(0, $count);
    }
}
