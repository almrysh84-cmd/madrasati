<?php

namespace App\Jobs;

use App\Models\Section;
use App\Models\Student;
use App\Services\TranscriptService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\ZipArchive;

/**
 * Feature 6 — طباعة Transcript جماعية لشعبة (Queue Job + chunk).
 * ZIP إذا تجاوز العدد حداً. يُخزَّن الناتج ويرسل إشعاراً عند الانتهاء.
 */
class GenerateBulkTranscriptsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 1;

    public function __construct(public int $sectionId, public int $adminId) {}

    public function handle(TranscriptService $svc): void
    {
        $studentIds = Student::where('section_id', $this->sectionId)->pluck('id');
        $zipPath = "transcripts/bulk_section_{$this->sectionId}_" . now()->format('Ymd_His') . ".zip";
        $disk = Storage::disk('local');
        $zip = new ZipArchive();
        $tmpFile = storage_path("app/{$zipPath}");
        $disk->makeDirectory('transcripts');
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $files = [];
        foreach ($studentIds as $id) {
            $path = $svc->generatePdf($id);
            $full = storage_path("app/{$path}");
            if (file_exists($full)) {
                $zip->addFile($full, "transcript_{$id}.pdf");
                $files[] = $path;
            }
        }
        $zip->close();

        // إشعار المدير بانتهاء المهمة
        $admin = \App\Models\User::find($this->adminId);
        if ($admin) {
            $admin->notify(new \App\Notifications\BulkJobCompletedNotification(
                'كشوف الدرجات', count($files), $zipPath
            ));
        }
    }
}
