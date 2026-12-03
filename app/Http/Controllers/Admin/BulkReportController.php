<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateBulkReportsJob;
use App\Services\BulkReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 7 — تقارير PDF جماعية: اختيار شعبة + نوع تقرير ← زر واحد (Queue + إشعار).
 */
class BulkReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    public function form(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $types = BulkReportService::TYPES;
        return view('pages.reports.bulk-form', compact('types'));
    }

    public function generate(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $data = $request->validate([
            'section_id' => 'required|integer',
            'type'       => 'required|in:' . implode(',', BulkReportService::TYPES),
        ]);
        GenerateBulkReportsJob::dispatch($data['section_id'], $data['type'], auth('web')->id());
        return back()->with('status', "بدأ إنشاء التقارير ({$data['type']}) للشعبة في الخلفية — سيصلك إشعار بالملف عند الانتهاء.");
    }

    public function download(Request $request, string $filename)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $path = 'reports/' . basename($filename);
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }
}
