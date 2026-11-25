<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessExportJob;
use App\Jobs\ProcessImportJob;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Services\EnhancedImportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 9 — استيراد/تصدير معزز (wizard 5 خطوات + سجل + rollback).
 */
class ImportExportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    /** صفحة الاستيراد (wizard) */
    public function importForm(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $entities = ['students', 'teachers', 'grades', 'attendance', 'fees', 'parents'];
        $logs = ImportLog::latest()->limit(20)->get();
        return view('pages.import-export.import', compact('entities', 'logs'));
    }

    /** تنزيل قالب جاهز */
    public function template(Request $request, string $entity, EnhancedImportExportService $svc)
    {
        $cols = $svc->templateColumns($entity);
        $headers = array_map(fn($c) => $c[0], $cols); // عربي
        return response()->streamDownload(function () use ($headers) {
            echo implode(',', $headers);
        }, "template_{$entity}.csv");
    }

    /** رفع + معاينة + إرسال للخلفية */
    public function upload(Request $request, EnhancedImportExportService $svc)
    {
        $this->authorize('create', \App\Models\Student::class);
        $data = $request->validate([
            'entity' => 'required|in:students,teachers,grades,attendance,fees,parents',
            'file'   => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'mode'   => 'nullable|in:upsert,insert_only,update_only',
        ]);
        $file = $request->file('file');
        // فحص MIME (أمان)
        if (!in_array($file->getClientMimeType(), ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel', 'text/csv', 'text/plain', 'application/csv'])) {
            return back()->withErrors('نوع الملف غير مسموح.xlsx/xls/csv فقط.');
        }
        $stored = $file->store('imports', 'local');
        $log = ImportLog::create([
            'user_id' => auth('web')->id(), 'entity' => $data['entity'],
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => $stored, 'mode' => $data['mode'] ?? 'upsert',
            'status' => 'pending',
        ]);
        ProcessImportJob::dispatch($log->id);
        return back()->with('status', 'بدأ الاستيراد في الخلفية — راقب السجل.');
    }

    /** rollback خلال 24 ساعة */
    public function rollback(Request $request, int $logId, EnhancedImportExportService $svc)
    {
        $log = ImportLog::findOrFail($logId);
        $deleted = $svc->rollback($log);
        return back()->with('status', "تم التراجع: حُذف {$deleted} سجل.");
    }

    /** صفحة التصدير */
    public function exportForm(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $logs = ExportLog::latest()->limit(20)->get();
        return view('pages.import-export.export', compact('logs'));
    }

    public function export(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $data = $request->validate(['entity' => 'required|in:students,teachers,grades,attendance,fees,parents']);
        $filename = "export_{$data['entity']}_" . now()->format('Ymd_His') . '.xlsx';
        $log = ExportLog::create([
            'user_id' => auth('web')->id(), 'entity' => $data['entity'],
            'filename' => $filename, 'format' => 'xlsx', 'status' => 'pending',
        ]);
        ProcessExportJob::dispatch($log->id);
        return back()->with('status', 'بدأ التصدير في الخلفية — سيصلك إشعار بالملف.');
    }

    public function downloadExport(int $id)
    {
        $log = ExportLog::findOrFail($id);
        abort_unless(!$log->isExpired() && Storage::disk('local')->exists("exports/{$log->filename}"), 404);
        return Storage::disk('local')->download("exports/{$log->filename}");
    }
}
