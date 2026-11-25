<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Feature 4 — Middleware: ضمان أن ولي الأمر يملك الطالب المطلوب فقط.
 * يمنع وصول ولي أمر لبيانات أبناء غيره. يفحص student_id من route parameter.
 */
class EnsureParentOwnsStudent
{
    public function handle(Request $request, Closure $next)
    {
        $parent = Auth::guard('parent')->user();
        if (!$parent) {
            return redirect()->route('login.show', ['parent']);
        }

        $studentId = $request->route('student')
            ?? $request->route('student_id')
            ?? $request->input('student_id');

        if ($studentId) {
            $owns = \App\Models\Student::where('id', $studentId)
                ->where('parent_id', $parent->id)
                ->exists();
            if (!$owns) {
                abort(403, 'لا تملك صلاحية الوصول لهذا الطالب.');
            }
        }
        return $next($request);
    }
}
