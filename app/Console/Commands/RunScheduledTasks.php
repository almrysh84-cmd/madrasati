<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\My_Parent;
use App\Models\Student;
use App\Models\ScheduledTaskRun;
use App\Models\User;
use App\Notifications\BulkJobCompletedNotification;
use App\Services\FeeAssignmentService;
use App\Services\ViolationService;
use App\Models\FeeType;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Feature 11 — أمر الأتمتة المركزي.
 * يُشغّل المهام المجدولة حسب التمكين، ويسجّل النتيجة + يُشعِر المدير عند الفشل.
 * كل مهمة في try/catch مستقل (فشل واحدة لا يوقف الباقي).
 */
class RunScheduledTasks extends Command
{
    protected $signature = 'app:run-scheduled {--task= : اسم مهمة محددة}';
    protected $description = 'تشغيل المهام المجدولة (يومية/أسبوعية/شهرية) مع تسجيل النتائج';

    public function handle(): int
    {
        ScheduledTaskRun::ensureSeeded();
        $task = $this->option('task');
        $rows = $task
            ? ScheduledTaskRun::where('name', $task)->get()
            : ScheduledTaskRun::where('enabled', true)->get();

        foreach ($rows as $row) {
            if (!$row->enabled && !$task) { continue; }
            $start = microtime(true);
            try {
                $this->runTask($row->name);
                $dur = (int) ((microtime(true) - $start) * 1000);
                ScheduledTaskRun::recordRun($row->name, 'success', null, $dur);
                $this->info("[{$row->name}] success ({$dur}ms)");
            } catch (\Throwable $e) {
                $dur = (int) ((microtime(true) - $start) * 1000);
                ScheduledTaskRun::recordRun($row->name, 'failed', $e->getMessage(), $dur);
                Log::error("Scheduled task {$row->name} failed: " . $e->getMessage());
                $this->error("[{$row->name}] failed: " . $e->getMessage());
                $this->notifyAdminFailure($row->name, $e->getMessage());
            }
        }
        return self::SUCCESS;
    }

    private function runTask(string $name): void
    {
        switch ($name) {
            case 'fees.daily':
                // توليد استحقاقات شهرية لأنواع الرسوم auto_generate
                $svc = app(FeeAssignmentService::class);
                foreach (FeeType::where('auto_generate', true)->where('frequency', 'monthly')->get() as $ft) {
                    $svc->generateForSection($ft->id, [], ['month' => now()->format('Y-m')]);
                }
                break;
            case 'absence.daily':
                // غياب متكرر ≥3 أيام خلال آخر أسبوع → مخالفة تلقائية + إشعار
                $svc = app(ViolationService::class);
                $absent = Attendance::where('attendence_status', false)
                    ->whereBetween('attendence_date', [now()->subDays(7), now()])
                    ->selectRaw('student_id, COUNT(*) as cnt')
                    ->groupBy('student_id')->having('cnt', '>=', 3)->pluck('student_id');
                foreach ($absent as $sid) {
                    $svc->record(['student_id' => $sid, 'violation_type_id' => 0, 'occurred_on' => now()]);
                }
                break;
            case 'report.weekly':
                // تقرير أسبوعي للمدير (إشعار بإحصاءات سريعة)
                $admin = User::first();
                $admin?->notify(new BulkJobCompletedNotification('التقرير الأسبوعي', Student::count(), 'weekly'));
                break;
            case 'backup.monthly':
                // يُفوَّض إلى spatie/laravel-backup عبر artisan call
                $this->call('backup:run');
                break;
            case 'promotion.readiness':
                $admin = User::first();
                $admin?->notify(new BulkJobCompletedNotification('جاهزية الترقية', 0, 'promotion-readiness'));
                break;
        }
    }

    private function notifyAdminFailure(string $task, string $error): void
    {
        $admin = User::first();
        $admin?->notify(new BulkJobCompletedNotification('فشل مهمة: ' . $task, 0, 'failed'));
    }
}
