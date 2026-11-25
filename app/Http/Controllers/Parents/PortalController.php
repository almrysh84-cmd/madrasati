<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Services\ParentPortalService;
use Illuminate\Http\Request;

/**
 * Feature 4 — كنترولر بوابة ولي الأمر.
 */
class PortalController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:parent', 'ensure.parent.owns.student']);
    }

    /** لوحة موحدة للأبناء */
    public function dashboard(Request $request)
    {
        return view('pages.parent.portal');
    }

    /** تفاصيل ابن محدد (محمي بـ EnsureParentOwnsStudent) */
    public function studentDetail(Request $request, int $student)
    {
        $svc = app(ParentPortalService::class);
        $parent = \Illuminate\Support\Facades\Auth::guard('parent')->user();
        $rows = $svc->dashboard($parent->id);
        $child = collect($rows)->firstWhere('id', $student);
        if (!$child) { abort(403); }
        return view('pages.parent.student-detail', ['child' => $child]);
    }

    /** صفحة مخالفات الأبناء (مرجع الإشعارات) */
    public function violations(Request $request)
    {
        $parent = \Illuminate\Support\Facades\Auth::guard('parent')->user();
        $childIds = \App\Models\Student::where('parent_id', $parent->id)->pluck('id');
        $violations = \App\Models\Violation::with('student:id,name', 'type:id,name_ar')
            ->whereIn('student_id', $childIds)->latest()->limit(50)->get();
        return view('pages.parent.violations', compact('violations'));
    }
}
