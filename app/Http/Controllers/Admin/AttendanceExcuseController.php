<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Section;
use Illuminate\Http\Request;

/**
 * مراجعة مبررات الغياب + التقرير الشهري للحضور (صلاحية الإدارة).
 *
 * كل الاستعلامات تخضع لعزل tenant عبر نماذج BelongsToTenant.
 */
class AttendanceExcuseController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    /** قائمة المبررات المعلّقة (والمراجَعة) للمراجعة */
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');

        $query = Attendance::with(['students' => fn($q) => $q->withTrashed(), 'grade', 'classroom', 'section', 'excuser'])
            ->where('excuse_status', $status)
            ->orderByDesc('attendence_date');

        $attendances = $query->paginate(30);

        return view('pages.admin.attendance.excuses', compact('attendances', 'status'));
    }

    /** مراجعة مبرر: اعتماد / رفض */
    public function review(Request $request, Attendance $attendance)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'note'     => 'nullable|string|max:500',
        ]);

        $note = $data['note'] ?? '';

        $attendance->update([
            'excuse_status' => $data['decision'],
            'excused_by'    => auth('web')->id(),
            'excused_at'    => now(),
            // إن رُفض مع وجود سبب سابق نُبقيه، وإن أُضيف ملاحظة نُلحقها بالسبب
            'excuse_reason' => $attendance->excuse_reason . ($note ? ' — ملاحظة الإدارة: ' . $note : ''),
        ]);

        toastr()->success($data['decision'] === 'approved' ? 'تم اعتماد المبرر' : 'تم رفض المبرر');
        return redirect()->back();
    }

    /** التقرير الشهري للحضور مع فلاتر (مرحلة/صف/شعبة/شهر) */
    public function monthly(Request $request)
    {
        $grades = Grade::orderBy('id')->get();
        $classrooms = collect();
        $sections = collect();

        $gradeId = $request->get('grade_id');
        $classroomId = $request->get('classroom_id');
        $sectionId = $request->get('section_id');
        $month = $request->get('month', date('Y-m'));

        if ($gradeId) {
            $classrooms = Classroom::where('Grade_id', $gradeId)->orderBy('id')->get();
        }
        if ($classroomId) {
            $sections = Section::where('Class_id', $classroomId)->orderBy('id')->get();
        }

        // بناء نطاق التاريخ للشهر
        [$year, $mon] = array_pad(explode('-', $month), 2, null);
        $report = collect();
        if ($year && $mon) {
            $rows = Attendance::query()
                ->selectRaw('student_id,
                    COUNT(*) AS total,
                    SUM(CASE WHEN attendence_status = true AND is_late = false THEN 1 ELSE 0 END) AS present,
                    SUM(CASE WHEN attendence_status = true AND is_late = true THEN 1 ELSE 0 END) AS late,
                    SUM(CASE WHEN attendence_status = false THEN 1 ELSE 0 END) AS absent,
                    SUM(CASE WHEN attendence_status = false AND excuse_status = "approved" THEN 1 ELSE 0 END) AS excused')
                ->with(['students' => fn($q) => $q->select('id', 'name', 'Grade_id', 'Classroom_id', 'section_id')])
                ->whereYear('attendence_date', $year)
                ->whereMonth('attendence_date', $mon)
                ->when($gradeId, fn($q) => $q->where('grade_id', $gradeId))
                ->when($classroomId, fn($q) => $q->where('classroom_id', $classroomId))
                ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
                ->groupBy('student_id')
                ->get();

            $report = $rows->map(function ($r) {
                $rate = $r->total > 0 ? round(((($r->present ?? 0) + ($r->late ?? 0) + ($r->excused ?? 0)) / $r->total) * 100, 1) : null;
                return [
                    'student' => $r->students?->getTranslation('name', 'ar') ?? '—',
                    'total'   => $r->total,
                    'present' => $r->present ?? 0,
                    'late'    => $r->late ?? 0,
                    'absent'  => $r->absent ?? 0,
                    'excused' => $r->excused ?? 0,
                    'rate'    => $rate,
                ];
            });
        }

        return view('pages.admin.attendance.monthly_report', compact(
            'grades', 'classrooms', 'sections', 'report',
            'gradeId', 'classroomId', 'sectionId', 'month'
        ));
    }
}
