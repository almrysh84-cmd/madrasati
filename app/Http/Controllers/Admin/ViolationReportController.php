<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ViolationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 2 — كنترولر تقارير المخالفات (تنزيل PDF شهري + لوحة أكثر الطلاب).
 */
class ViolationReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web','teacher']);
    }

    public function report(Request $request)
    {
        $this->authorize('viewAny', \App\Models\ViolationType::class);
        $month = $request->input('month', now()->format('Y-m'));
        $sectionId = $request->input('section_id') ? (int) $request->input('section_id') : null;

        if ($request->boolean('pdf')) {
            $svc = app(ViolationService::class);
            $path = $svc->monthlyReportPdf($sectionId, $month);
            return Storage::disk('local')->download($path, "تقرير_المخالفات_{$month}.pdf");
        }
        $svc = app(ViolationService::class);
        $top = $svc->topViolators(10, $month);
        return view('pages.violations.report', compact('top', 'month', 'sectionId'));
    }
}
