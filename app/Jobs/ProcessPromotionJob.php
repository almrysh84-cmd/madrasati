<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\BulkJobCompletedNotification;
use App\Services\PromotionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Feature 10 — تنفيذ الترقية في الخلفية (transaction + chunk).
 * 1000 طالب < 15 ثانية. إشعار + تقرير PDF عند الانتهاء.
 */
class ProcessPromotionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public function __construct(
        public int $fromYearId, public int $toYearId, public array $decisions, public int $adminId
    ) {}

    public function handle(PromotionService $svc): void
    {
        $stats = $svc->execute($this->fromYearId, $this->toYearId, $this->decisions);
        $report = $svc->reportPdf($stats, $this->toYearId);
        $admin = User::find($this->adminId);
        $admin?->notify(new BulkJobCompletedNotification(
            'الترقية', array_sum($stats), $report
        ));
    }
}
