<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Repository\DashboardRepositoryInterface;
use Illuminate\Http\Request;

/**
 * متحكم لوحة التحكم الإحصائية
 *
 * المطور: أحمد المريش
 * المشروع: madrasati - نظام إدارة المدارس
 */
class DashboardController extends Controller
{
    protected $dashboardRepository;

    public function __construct(DashboardRepositoryInterface $dashboardRepository)
    {
        $this->dashboardRepository = $dashboardRepository;
    }

    /**
     * عرض لوحة التحكم مع الرسوم البيانية (يدعم فلاتر المرحلة/الصف/الشعبة).
     */
    public function index(Request $request)
    {
        return $this->dashboardRepository->index($request);
    }

    /**
     * بيانات الرسوم البيانية (JSON API)
     */
    public function chartData(Request $request)
    {
        return $this->dashboardRepository->chartData($request);
    }

    /**
     * أحداث التقويم (JSON) — بديل خفيف لمكوّن Livewire:Calendar.
     * GET يُرجع أحداث المدرسة الحالية، POST يضيف حدثاً جديداً.
     */
    public function events(Request $request)
    {
        if ($request->isMethod('POST')) {
            $data = $request->validate([
                'title' => 'required|string|max:120',
                'start' => 'required|string|max:20',
            ]);
            $ev = \App\Models\Event::create([
                'title' => $data['title'],
                'start' => $data['start'],
            ]);
            return response()->json($ev, 201);
        }
        $events = \App\Models\Event::select('id', 'title', 'start')->get();
        return response()->json($events);
    }

    /**
     * صفحة التحليلات الشاملة (إحصاءات/حضور/مالية/مواد).
     * نُقلت من كلوجر المسار لتسهيل route:cache.
     */
    public function analytics(\App\Services\AnalyticsService $analytics)
    {
        $stats = $analytics->dashboardStats();
        $studentsByGrade = $analytics->studentsByGrade();
        $attendanceTrend = $analytics->attendanceTrend(30);
        $topStudents = $analytics->topStudents(10);
        $financial = $analytics->financialReport();
        $subjectAverages = $analytics->subjectAverages();
        return view('pages.admin.analytics', compact('stats', 'studentsByGrade', 'attendanceTrend', 'topStudents', 'financial', 'subjectAverages'));
    }
}
