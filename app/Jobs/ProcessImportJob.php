<?php

namespace App\Jobs;

use App\Models\ImportLog;
use App\Services\EnhancedImportExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Feature 9 — تنفيذ الاستيراد في الخلفية (chunk 500 + transaction لكل دفعة).
 * يقرأ الملف المرفوع، يطبّق خريطة الأعمدة، ثم upsert + تقرير أخطاء.
 */
class ProcessImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(public int $logId) {}

    public function handle(EnhancedImportExportService $svc): void
    {
        $log = ImportLog::findOrFail($this->logId);
        try {
            $log->update(['status' => 'processing']);
            // قراءة الصفوف + تطبيق خريطة الأعمدة
            $rows = Excel::toCollection(null, $log->stored_filename, 'local');
            $sheet = $rows->first();
            if (!$sheet || $sheet->isEmpty()) {
                $log->update(['status' => 'failed']);
                return;
            }
            $headers = $sheet->first()->toArray();
            $dataRows = $sheet->slice(1)->values();

            $map = $log->column_map ?? $svc->autoMapHeaders($headers, $log->entity);
            $mapped = $dataRows->map(function ($r) use ($headers, $map) {
                $row = [];
                foreach ($headers as $i => $h) {
                    $field = $map[$h] ?? null;
                    if ($field) { $row[$field] = $r[$i] ?? null; }
                }
                return $row;
            })->filter(fn($r) => !empty($r));

            if ($mapped->count() > EnhancedImportExportService::MAX_ROWS) {
                $log->update(['status' => 'failed', 'error_rows' => $mapped->count()]);
                return;
            }
            $svc->importRows($log->entity, $mapped, 'email', $log);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed']);
            throw $e;
        }
    }
}
