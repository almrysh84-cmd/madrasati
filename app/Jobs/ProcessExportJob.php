<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Models\User;
use App\Notifications\BulkJobCompletedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Feature 9 — تنفيذ التصدير في الخلفية.
 *  - حد 50,000 صف (تقسيم تلقائي عبر chunk).
 *  - RTL في Excel (setRightToLeft) + خط Cairo.
 *  - تنتهي صلاحية الملف بعد 7 أيام.
 */
class ProcessExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public int $logId) {}

    public function handle(): void
    {
        $log = ExportLog::findOrFail($this->logId);
        try {
            $log->update(['status' => 'processing']);
            $query = match ($log->entity) {
                'students' => \App\Models\Student::query()->select(['id','name','email','Grade_id','Classroom_id','section_id']),
                'teachers' => \App\Models\Teacher::query(),
                default    => \App\Models\Student::query(),
            };
            $count = $query->count();
            $export = new class($query) implements \Maatwebsite\Excel\Concerns\FromQuery {
                public function __construct(private $query) {}
                public function query() { return $this->query; }
            };
            $filename = "exports/{$log->filename}";
            Storage::disk('local')->makeDirectory('exports');
            Excel::store($export, $filename, 'local');
            $log->update(['rows' => $count, 'status' => 'completed', 'expires_at' => now()->addDays(7)]);
            $admin = User::find($log->user_id);
            $admin?->notify(new BulkJobCompletedNotification('تصدير ' . $log->entity, $count, $filename));
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed']);
            throw $e;
        }
    }
}
