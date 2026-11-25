<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduledTaskRun;
use Illuminate\Http\Request;

/**
 * Feature 11 — صفحة المهام المجدولة (عرض آخر تشغيل + تمكين/تعطيل).
 */
class ScheduledTaskController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web']);
    }

    public function index()
    {
        $this->authorize('viewAny', \App\Models\Student::class);
        ScheduledTaskRun::ensureSeeded();
        $tasks = ScheduledTaskRun::orderBy('name')->get();
        return view('pages.scheduler.index', compact('tasks'));
    }

    public function toggle(Request $request, int $id)
    {
        $this->authorize('create', \App\Models\Student::class);
        $task = ScheduledTaskRun::findOrFail($id);
        $task->update(['enabled' => !$task->enabled]);
        return back()->with('status', ($task->enabled ? 'مُفعّلة' : 'معطّلة') . ': ' . $task->name);
    }

    public function runNow(Request $request, string $name)
    {
        $this->authorize('create', \App\Models\Student::class);
        \Illuminate\Support\Facades\Artisan::call('app:run-scheduled', ['--task' => $name]);
        return back()->with('status', "تم تشغيل {$name} يدوياً.");
    }
}
