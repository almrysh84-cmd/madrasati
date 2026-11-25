<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\Attendance;
use App\Models\StudentGrade;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Feature 12 — فحص صحة النظام (app:health-check).
 * يفحص: اتصال DB + orphan records + إصدار Laravel + حجم الجداول.
 * يجب أن ينتهي < 5 ثوانٍ.
 */
class HealthCheck extends Command
{
    protected $signature = 'app:health-check';
    protected $description = 'فحص صحة النظام: DB، orphan records، إصدار Laravel، إحصاءات';

    public function handle(): int
    {
        $start = microtime(true);
        $report = [];

        // 1) اتصال DB
        try {
            DB::select('SELECT 1');
            $report['db'] = 'ok';
        } catch (\Throwable $e) {
            $report['db'] = 'fail: ' . $e->getMessage();
        }

        // 2) orphan records: حضور لطالب غير موجود
        try {
            $orphanAttendance = Attendance::whereNotIn('student_id', Student::pluck('id'))->count();
            $orphanGrades = StudentGrade::whereNotIn('student_id', Student::pluck('id'))->count();
            $report['orphans'] = ['attendance' => $orphanAttendance, 'grades' => $orphanGrades];
        } catch (\Throwable $e) {
            $report['orphans'] = 'check failed';
        }

        // 3) إصدارات
        $report['laravel'] = app()->version();
        $report['php'] = PHP_VERSION;

        // 4) إحصاءات سريعة
        try {
            $report['counts'] = [
                'students' => Student::count(),
                'teachers' => DB::table('teachers')->count(),
                'users'    => DB::table('users')->count(),
            ];
        } catch (\Throwable $e) {
            $report['counts'] = 'skip';
        }

        $report['duration_ms'] = (int) ((microtime(true) - $start) * 1000);
        $this->info(json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return self::SUCCESS;
    }
}
