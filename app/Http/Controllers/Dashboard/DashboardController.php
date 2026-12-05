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
     * عرض لوحة التحكم مع الرسوم البيانية
     */
    public function index()
    {
        return $this->dashboardRepository->index();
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
}
