<?php

namespace App\Repository;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\My_Parent;
use App\Models\Section;
use App\Models\Grade;
use App\Models\Classroom;
use App\Models\Attendance;
use App\Models\Fee_invoice;
use App\Models\ReceiptStudent;
use App\Models\Quizze;
use App\Models\Degree;
use App\Models\Subject;
use App\Models\Library;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * مستودع لوحة التحكم الإحصائية
 *
 * المطور: أحمد المريش
 * المشروع: madrasati - نظام إدارة المدارس
 */
class DashboardRepository implements DashboardRepositoryInterface
{
    // مدة التخزين المؤقت للإحصائيات (5 دقائق) - Feature 6
    const CACHE_TTL = 300;

    /**
     * استرجاع آمن من الذاكرة المؤقتة مع fallback عند فشل Redis
     * إذا فشل التخزين المؤقت (مثلاً Redis غير متاح)، يتم تنفيذ callback مباشرة
     *
     * @param string   $key      مفتاح التخزين
     * @param int      $ttl      وقت الانتهاء بالثواني
     * @param callable $callback الدالة المنفذة عند عدم وجود القيمة
     * @return mixed
     */
    private function safeRemember(string $key, int $ttl, callable $callback)
    {
        try {
            return Cache::remember($key, $ttl, $callback);
        } catch (\Exception $e) {
            Log::warning('Dashboard cache failed, executing directly: ' . $e->getMessage());
            return $callback();
        }
    }

    /**
     * عرض لوحة التحكم مع البيانات الإحصائية
     *
     * كل بيانات اللوحة تُجمَّع في مفتاح كاش واحد لكل tenant → قراءة DB واحدة
     * بدل 5+ قراءات منفصلة (كل ذهاب-وإياب إلى Neon ~300ms على Vercel serverless).
     */
    /**
     * عرض لوحة التحكم مع البيانات الإحصائية.
     *
     * يخزّن HTML المُعرض لكل مستخدم (60s) لتجنّب إعادة ترجمة الـBlade view
     * وقراءة الكاش في كل طلب — أكبر مكسب على Vercel serverless حيث كل طلب
     * بارد أساساً. رسائل flash تُعرض طازجة (تخطّي الكاش).
     * عند وجود فلاتر (مرحلة/صف/شعبة) يتخطّى الكاش ليعكس البيانات المفلترة.
     */
    public function index(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::guard('web')->user();

        $filters = $this->extractFilters($request);
        $hasFilters = $filters['grade_id'] || $filters['classroom_id'] || $filters['section_id'];

        // رسائل flash تُعرض دون كاش (تغذية راجعة لمرة واحدة)
        if (session()->has('message') || session()->has('success') || session()->has('error') || session()->has('errors') || $hasFilters) {
            return view('dashboard', $this->gatherDashboardData($filters));
        }

        $userId = $user?->id ?? 0;
        $html = $this->safeRemember('dashboard:html:' . $userId, 60, function () {
            return view('dashboard', $this->gatherDashboardData())->render();
        });

        return response($html);
    }

    /** استخراج فلاتر اللوحة من الطلب */
    private function extractFilters(Request $request): array
    {
        return [
            'grade_id'     => $request->get('grade_id') ? (int) $request->get('grade_id') : null,
            'classroom_id' => $request->get('classroom_id') ? (int) $request->get('classroom_id') : null,
            'section_id'   => $request->get('section_id') ? (int) $request->get('section_id') : null,
        ];
    }

    /**
     * جمع كل بيانات اللوحة في مفتاح كاش واحد لكل tenant → قراءة DB واحدة.
     * @param array|null $filters عند تمريرها (ولو جزئياً) يتخطّى الكاش.
     */
    private function gatherDashboardData(?array $filters = null): array
    {
        $tenantId = app(\App\Services\TenantManager::class)->currentId();
        $hasFilters = $filters && ($filters['grade_id'] || $filters['classroom_id'] || $filters['section_id']);

        $build = function () use ($filters) {
            // إحصائيات عامة
        $stats = [
                'students_count'     => Student::count(),
                'teachers_count'     => Teacher::count(),
                'parents_count'      => My_Parent::count(),
                'sections_count'     => Section::count(),
                'grades_count'       => Grade::count(),
                'classrooms_count'   => Classroom::count(),
                'quizzes_count'      => Quizze::count(),
                'subjects_count'     => Subject::count(),
                'fee_invoices_count' => Fee_invoice::count(),
                'receipts_count'     => ReceiptStudent::count(),
                'library_count'      => Library::count(),
            ];

            // توزيع الطلاب حسب المرحلة
            $studentsByGrade = Student::select('Grade_id', DB::raw('count(*) as total'))
                ->with('grade')->groupBy('Grade_id')->get()
                ->map(function ($item) {
                    return [
                        'name'  => $item->grade ? $item->grade->getTranslation('Name', 'ar') : 'غير محدد',
                        'count' => $item->total,
                    ];
                });

            // توزيع الطلاب حسب النوع
            $studentsByGender = Student::select('gender_id', DB::raw('count(*) as total'))
                ->with('gender')->groupBy('gender_id')->get()
                ->map(function ($item) {
                    return [
                        'name'  => $item->gender ? $item->gender->getTranslation('Name', 'ar') : 'غير محدد',
                        'count' => $item->total,
                    ];
                });

            // نسبة الحضور والغياب لهذا الشهر (مخزّنة الآن بدل استعلامين لكل طلب)
            $currentMonth = date('m');
            $currentYear  = date('Y');
            $presentCount = Attendance::where('attendence_status', true)
                ->whereMonth('attendence_date', $currentMonth)
                ->whereYear('attendence_date', $currentYear)
                ->count();
            $absentCount = Attendance::where('attendence_status', false)
                ->whereMonth('attendence_date', $currentMonth)
                ->whereYear('attendence_date', $currentYear)
                ->count();

            // الرسوم
            $totalInvoiced  = Fee_invoice::sum('amount');
            $totalCollected = ReceiptStudent::sum('Debit');
            $totalPending   = max($totalInvoiced - $totalCollected, 0);

            // آخر 7 أيام حضور — استعلام واحد مجمَّع
            $startDate = date('Y-m-d', strtotime('-6 days'));
            $rows = Attendance::selectRaw('attendence_date, attendence_status, COUNT(*) as cnt')
                ->whereBetween('attendence_date', [$startDate, date('Y-m-d')])
                ->groupBy('attendence_date', 'attendence_status')
                ->get();
            $map = [];
            foreach ($rows as $r) {
                $map[$r->attendence_date][$r->attendence_status] = $r->cnt;
            }
            $last7Days = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $last7Days[] = [
                    'date'    => $date,
                    'present' => $map[$date][1] ?? 0,
                    'absent'  => $map[$date][0] ?? 0,
                ];
            }

            // أحدث السجلات — Eager-load العلاقات المعروضة في الجداول لتفادي N+1
            // (كان ~45 استعلام لكل طلب على اللوحة → الآن 4 استعلامات فقط).
            $recentStudents  = Student::with(['grade', 'classroom', 'section', 'gender'])->latest()->take(5)->get();
            $recentTeachers  = Teacher::with(['genders', 'specializations'])->latest()->take(5)->get();
            $recentParents   = My_Parent::latest()->take(5)->get();
            $recentInvoices  = Fee_invoice::with(['student', 'classroom', 'grade', 'section'])->latest()->take(10)->get();

            // ===== طلاب يحتاجون متابعة (Feature 6) =====
            // حضور < 75% أو مواد راسبة أو رسوم مستحقة، ضمن نطاق الفلاتر.
            $followUp = $this->followUpStudents($filters);

            // خيارات الفلاتر للعرض
            $gradeOptions     = Grade::orderBy('id')->get();
            $classroomOptions = $filters && $filters['grade_id']
                ? Classroom::where('Grade_id', $filters['grade_id'])->orderBy('id')->get()
                : collect();
            $sectionOptions   = $filters && $filters['classroom_id']
                ? Section::where('Class_id', $filters['classroom_id'])->orderBy('id')->get()
                : collect();

            return compact(
                'stats', 'studentsByGrade', 'studentsByGender',
                'presentCount', 'absentCount',
                'totalInvoiced', 'totalCollected', 'totalPending',
                'last7Days', 'recentStudents', 'recentTeachers', 'recentParents', 'recentInvoices',
                'followUp', 'gradeOptions', 'classroomOptions', 'sectionOptions', 'filters'
            );
        };

        // عند وجود فلاتر: تنفيذ مباشر دون كاش ليعكس البيانات المفلترة
        if ($hasFilters) {
            return $build();
        }
        return $this->safeRemember('dashboard:all:' . $tenantId, self::CACHE_TTL, $build);
    }

    /**
     * طلاب يحتاجون متابعة: نسبة حضور < 75% أو مواد راسبة أو رسوم مستحقة.
     * @param array|null $filters
     */
    private function followUpStudents(?array $filters = null): \Illuminate\Support\Collection
    {
        $gradeId     = $filters['grade_id'] ?? null;
        $classroomId = $filters['classroom_id'] ?? null;
        $sectionId   = $filters['section_id'] ?? null;

        // نسبة الحضور لكل طالب (آخر 30 يوماً)
        $since = date('Y-m-d', strtotime('-30 days'));
        $attRows = Attendance::selectRaw('student_id,
                COUNT(*) AS total,
                SUM(CASE WHEN attendence_status = true THEN 1 ELSE 0 END) AS present_cnt')
            ->where('attendence_date', '>=', $since)
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        // المواد الراسبة (متوسط < 50) لكل طالب
        $failRows = \Illuminate\Support\Facades\DB::table('degrees')
            ->join('quizzes', 'degrees.quizze_id', '=', 'quizzes.id')
            ->selectRaw('degrees.student_id, COUNT(DISTINCT quizzes.subject_id) AS failed')
            ->groupBy('degrees.student_id')
            ->havingRaw('AVG(degrees.score) < 50')
            ->get()
            ->keyBy('student_id');

        // الرسوم المستحقة لكل طالب
        $feeRows = Fee_invoice::selectRaw('student_id, SUM(amount) as invoiced')
            ->groupBy('student_id')
            ->get();
        // عمود "Debit" بحرف كبير — نستعمل DB::raw ليُقتبس صحيحاً على pgsql
        $receiptRows = ReceiptStudent::select('student_id', DB::raw('SUM("Debit") as paid'))
            ->groupBy('student_id')
            ->get()->keyBy('student_id');
        $debtByStudent = [];
        foreach ($feeRows as $f) {
            $paid = $receiptRows[$f->student_id]->paid ?? 0;
            $debt = $f->invoiced - $paid;
            if ($debt > 0) {
                $debtByStudent[$f->student_id] = round($debt, 0);
            }
        }

        //候选ون: حضور منخفض أو رسوب أو مدينون
        $candidateIds = array_unique(array_merge(
            $attRows->filter(fn($r) => $r->total > 0 && (($r->present_cnt / $r->total) * 100) < 75)->keys()->all(),
            $failRows->keys()->all(),
            array_keys($debtByStudent),
        ));

        if (!$candidateIds) {
            return collect();
        }

        $students = Student::with(['grade', 'classroom', 'section'])
            ->whereIn('id', $candidateIds)
            ->when($gradeId, fn($q) => $q->where('Grade_id', $gradeId))
            ->when($classroomId, fn($q) => $q->where('Classroom_id', $classroomId))
            ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
            ->take(20)->get();

        return $students->map(function ($s) use ($attRows, $failRows, $debtByStudent) {
            $att = $attRows->get($s->id);
            $rate = $att && $att->total > 0 ? round(($att->present_cnt / $att->total) * 100, 0) : null;
            return [
                'id'       => $s->id,
                'name'     => $s->getTranslation('name', 'ar'),
                'grade'    => $s->grade?->getTranslation('Name', 'ar') ?? '—',
                'section'  => $s->section?->getTranslation('Name_Section', 'ar') ?? '—',
                'att_rate' => $rate,
                'failed'   => $failRows->has($s->id) ? $failRows[$s->id]->failed : 0,
                'debt'     => $debtByStudent[$s->id] ?? 0,
            ];
        })->values();
    }

    /**
     * بيانات الرسوم البيانية (JSON) - للاستخدام عبر AJAX
     */
    public function chartData(Request $request)
    {
        $type = $request->get('type', 'overview');

        switch ($type) {
            case 'students_by_grade':
                return $this->studentsByGradeData();
            case 'students_by_gender':
                return $this->studentsByGenderData();
            case 'attendance_7days':
                return $this->attendance7DaysData();
            case 'fees_overview':
                return $this->feesOverviewData();
            default:
                return $this->overviewData();
        }
    }

    private function studentsByGradeData()
    {
        $data = Student::select('Grade_id', DB::raw('count(*) as total'))
            ->with('grade')
            ->groupBy('Grade_id')
            ->get();

        return response()->json([
            'labels' => $data->map(fn($i) => $i->grade ? $i->grade->getTranslation('Name', 'ar') : 'غير محدد'),
            'values' => $data->pluck('total'),
        ]);
    }

    private function studentsByGenderData()
    {
        $data = Student::select('gender_id', DB::raw('count(*) as total'))
            ->with('gender')
            ->groupBy('gender_id')
            ->get();

        return response()->json([
            'labels' => $data->map(fn($i) => $i->gender ? $i->gender->getTranslation('Name', 'ar') : 'غير محدد'),
            'values' => $data->pluck('total'),
        ]);
    }

    private function attendance7DaysData()
    {
        // P1-3 fix: single grouped query instead of 14 COUNT queries.
        $startDate = date('Y-m-d', strtotime('-6 days'));
        $endDate = date('Y-m-d');

        $rows = Attendance::selectRaw('attendence_date, attendence_status, COUNT(*) as cnt')
            ->whereBetween('attendence_date', [$startDate, $endDate])
            ->groupBy('attendence_date', 'attendence_status')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[$r->attendence_date][$r->attendence_status] = $r->cnt;
        }

        $labels = [];
        $present = [];
        $absent  = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $labels[] = $date;
            $present[] = $map[$date][1] ?? 0;
            $absent[]  = $map[$date][0] ?? 0;
        }
        return response()->json([
            'labels'  => $labels,
            'present' => $present,
            'absent'  => $absent,
        ]);
    }

    private function feesOverviewData()
    {
        $totalInvoiced  = (float) Fee_invoice::sum('amount');
        $totalCollected = (float) ReceiptStudent::sum('Debit');
        $totalPending   = max($totalInvoiced - $totalCollected, 0);
        return response()->json([
            'labels' => ['المحصّل', 'المتبقي'],
            'values' => [$totalCollected, $totalPending],
        ]);
    }

    private function overviewData()
    {
        return response()->json([
            'students'    => Student::count(),
            'teachers'    => Teacher::count(),
            'parents'     => My_Parent::count(),
            'sections'    => Section::count(),
            'quizzes'     => Quizze::count(),
            'fee_invoices'=> Fee_invoice::count(),
        ]);
    }
}
