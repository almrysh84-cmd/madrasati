<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentGrade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Feature 12 — صفحة النظام والصيانة للمدير (كل شيء من صفحة واحدة).
 */
class SystemController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    public function index()
    {
        $this->authorize('viewAny', Student::class);
        $laravel = app()->version();
        $php = PHP_VERSION;
        $orphanAttendance = Attendance::whereNotIn('student_id', Student::pluck('id'))->count();
        $orphanGrades = StudentGrade::whereNotIn('student_id', Student::pluck('id'))->count();
        $inMaintenance = app()->isDownForMaintenance();
        return view('pages.system.index', compact('laravel', 'php', 'orphanAttendance', 'orphanGrades', 'inMaintenance'));
    }

    public function healthCheck()
    {
        $exit = Artisan::call('app:health-check');
        return response()->json(['output' => Artisan::output(), 'exit' => $exit]);
    }

    public function toggleMaintenance(Request $request)
    {
        $this->authorize('create', Student::class);
        $request->validate(['confirm' => 'required|accepted']);
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
            return back()->with('status', 'تم رفع وضع الصيانة.');
        }
        Artisan::call('down', ['--message' => 'النظام قيد الصيانة، نعود قريباً.', '--retry' => 60]);
        return back()->with('status', 'تم تفعيل وضع الصيانة.');
    }

    public function backupNow(Request $request)
    {
        $this->authorize('create', Student::class);
        $request->validate(['confirm' => 'required|accepted']);
        // serverless-safe: استخدم المستودع (ناسك DB أصلي + تخزين في جدول backups)
        // بدل Artisan::call('backup:run') الذي يفشل على قرص Vercel للقراءة فقط.
        return app(\App\Repository\BackupRepositoryInterface::class)->create();
    }
}
