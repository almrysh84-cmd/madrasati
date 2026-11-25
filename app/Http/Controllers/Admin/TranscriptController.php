<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateBulkTranscriptsJob;
use App\Services\TranscriptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Feature 6 — كنترولر Transcript (عرض + PDF فردي + طباعة جماعية لشعبة).
 */
class TranscriptController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    /** عرض Transcript لطالب */
    public function show(int $studentId, TranscriptService $svc)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $data = $svc->build($studentId);
        return view('pages.transcripts.show', $data);
    }

    /** PDF فردي */
    public function pdf(int $studentId, Request $request, TranscriptService $svc)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $path = $svc->generatePdf($studentId, [
            'schoolName' => $request->input('school', config('app.name')),
            'signatures' => array_filter(explode(',', $request->input('signatures', 'مدير المدرسة,المرشد الأكاديمي'))),
        ]);
        return Storage::disk('local')->download($path, "كشف_درجات_{$studentId}.pdf");
    }

    /** طباعة جماعية لشعبة (Queue Job + إشعار) */
    public function bulk(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        $request->validate(['section_id' => 'required|integer']);
        GenerateBulkTranscriptsJob::dispatch((int) $request->input('section_id'), auth('web')->id());
        return back()->with('status', 'بدأ إنشاء كشوف الدرجات للشعبة في الخلفية — ستصل إشعاراً عند الانتهاء.');
    }
}
