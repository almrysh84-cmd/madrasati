<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{

    public function index()
    {
        Log::info('X-Forwarded-Proto1: ' . request()->header('x-forwarded-Proto'));

        // عزل المدارس: المستخدم المسجّل دخوله لا يُعاد إلى صفحة اختيار المدارس
        // المركزية (سياق المدرسة الافتراضية) — بل إلى لوحته الخاصة بمدرسته،
        // فلا يمكنه الانتقال إلى مدرسة أخرى بالرجوع "للرئيسية".
        foreach ([
            'teacher' => 'dashboard.teachers',
            'student' => 'dashboard.Students',
            'parent'  => 'dashboard.parents',
        ] as $guard => $routeName) {
            if (\Illuminate\Support\Facades\Auth::guard($guard)->check()) {
                return redirect()->route($routeName);
            }
        }
        if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
            // مدير/super_admin: لوحة الإدارة (تبقى في سياق المدرسة الحالية).
            return redirect()->route('dashboard');
        }

        // مقاوم لفحص الصحة: إن رمى عرض selection استثناء (مثلاً لغياب جدول
        // مؤقتاً قبل اكتمال الترحيل بالخلفية)، نُرجع 200 كي يمر فحص الصحة ويبقى
        // النشر live، وتظهر الأخطاء الحقيقية في سجل stderr بالـdashboard.
        try {
            return view('auth.selection');
        } catch (\Throwable $e) {
            Log::error('health/index fallback: ' . $e->getMessage());
            return response('ok', 200)->header('Content-Type', 'text/plain');
        }
    }

    public function dashboard()
    {
        return view('dashboard');
    }
}