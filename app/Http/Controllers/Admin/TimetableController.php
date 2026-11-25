<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TimetableService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Period;

/**
 * Feature 3 — طباعة PDF لجدول الحصص (شعبة/معلم).
 */
class TimetableController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web','teacher']);
    }

    public function pdf(Request $request, TimetableService $svc)
    {
        $this->authorize('viewAny', \App\Models\Timetable::class);
        $sectionId = (int) $request->input('section_id');
        $academicYear = $request->input('academic_year', date('Y') . '/' . (date('Y') + 1));
        $grid = $svc->gridForSection($sectionId, $academicYear);
        $periods = Period::orderBy('number')->get();
        $days = TimetableService::DAYS;

        $pdf = Pdf::loadView('pages.timetable.grid-pdf', compact('grid', 'periods', 'days', 'sectionId', 'academicYear'))
            ->setOption('isRTL', true);
        return $pdf->download("جدول_الحصص_شعبة{$sectionId}.pdf");
    }
}
