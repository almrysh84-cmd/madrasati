<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\BulkJobCompletedNotification;
use App\Services\BulkReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Feature 7 — توليد تقارير PDF جماعية في الخلفية.
 *  - chunk(50) لكل دفعة.
 *  - ZIP إذا تجاوز العدد 50 صفحة.
 *  - إشعار المدير عند الانتهاء مع رابط التنزيل.
 *  معيار القبول: 500 شهادة < 60 ثانية في الخلفية.
 */
class GenerateBulkReportsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(
        public int $sectionId,
        public string $type,
        public int $adminId
    ) {}

    public function handle(BulkReportService $svc): void
    {
        $studentIds = $svc->studentsForSection($this->sectionId);
        $total = $studentIds->count();
        $files = [];

        // chunk(50) — قاعدة 8
        foreach ($studentIds->chunk(50) as $chunk) {
            foreach ($chunk as $id) {
                $files[] = $svc->renderOne($this->type, $id);
            }
        }

        $disk = Storage::disk('local');
        $zipPath = "reports/bulk_{$this->type}_section_{$this->sectionId}_" . now()->format('Ymd_His') . '.zip';
        $finalPath = $zipPath;

        if ($total > 50) {
            // تجميع في ZIP
            $disk->makeDirectory('reports');
            $zip = new ZipArchive();
            $zip->open(storage_path("app/{$zipPath}"), ZipArchive::CREATE | ZipArchive::OVERWRITE);
            foreach ($files as $f) {
                $full = storage_path("app/{$f}");
                if (file_exists($full)) {
                    $zip->addFile($full, basename($f));
                }
            }
            $zip->close();
        } else {
            // عدا ذلك، أعد أول ملف (أو اجمع في ZIP صغير دائماً لتوحيد التنزيل)
            $disk->makeDirectory('reports');
            $zip = new ZipArchive();
            $zip->open(storage_path("app/{$zipPath}"), ZipArchive::CREATE | ZipArchive::OVERWRITE);
            foreach ($files as $f) {
                $full = storage_path("app/{$f}");
                if (file_exists($full)) { $zip->addFile($full, basename($f)); }
            }
            $zip->close();
        }

        $admin = User::find($this->adminId);
        $admin?->notify(new BulkJobCompletedNotification(
            'تقارير جماعية', $total, $finalPath
        ));
    }
}
