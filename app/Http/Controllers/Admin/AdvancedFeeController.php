<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeAssignment;
use App\Services\FeeAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 1 — كنترولر الرسوم المتقدمة (نقاط نهاية HTTP تكمّل مكوّن Livewire).
 */
class AdvancedFeeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    /** صفحة أنواع الرسوم (تعرض مكوّن Livewire) */
    public function index()
    {
        return view('pages.fees.manage');
    }

    /** تنزيل كشف حساب طالب PDF */
    public function statement(Request $request, int $studentId)
    {
        $this->authorize('viewAny', \App\Models\FeeType::class);
        $svc = app(FeeAssignmentService::class);
        $path = $svc->generateStatementPdf($studentId);
        return Storage::disk('local')->download($path, "كشف_حساب_{$studentId}.pdf");
    }

    /** قائمة استحقاقات طالب (لولي الأمر/الإدارة) */
    public function assignments(int $studentId)
    {
        $rows = FeeAssignment::with('feeType')
            ->where('student_id', $studentId)
            ->latest()->get();
        return response()->json($rows);
    }
}
