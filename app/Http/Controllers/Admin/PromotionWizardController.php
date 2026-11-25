<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPromotionJob;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Services\PromotionService;
use Illuminate\Http\Request;

/**
 * Feature 10 — معالج ترقية نهاية العام (4 خطوات):
 *  1) اختيار السنة الحالية والجديدة.
 *  2) اختيار المرحلة.
 *  3) معاينة القرارات (قابلة للتعديل يدوياً).
 *  4) تنفيذ (Queue Job + backup + تقرير PDF).
 */
class PromotionWizardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    public function step1(Request $request)
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $grades = Grade::orderBy('id')->get();
        return view('pages.promotion.wizard', compact('years', 'grades'));
    }

    public function preview(Request $request, PromotionService $svc)
    {
        $data = $request->validate([
            'from_year' => 'required|integer', 'to_year' => 'required|integer',
            'grade_id'  => 'required|integer',
        ]);
        $rows = $svc->preview((int) $data['grade_id']);
        return response()->json(['rows' => $rows, 'from_year' => $data['from_year'], 'to_year' => $data['to_year']]);
    }

    public function execute(Request $request, PromotionService $svc)
    {
        $this->authorize('create', \App\Models\Student::class);
        $data = $request->validate([
            'from_year' => 'required|integer', 'to_year' => 'required|integer',
            'decisions' => 'required|array',
        ]);
        // نسخ احتياطي قبل الترقية (spatie/laravel-backup موجود) — يُترك للـ admin يدوياً أو scheduled.
        ProcessPromotionJob::dispatch($data['from_year'], $data['to_year'], $data['decisions'], auth('web')->id());
        return back()->with('status', 'بدأت الترقية في الخلفية — سيصلك تقرير PDF عند الانتهاء.');
    }
}
