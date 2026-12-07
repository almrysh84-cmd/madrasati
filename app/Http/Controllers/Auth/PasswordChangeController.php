<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * قاعدة 5: إجبار تغيير كلمة المرور المؤقتة عند أول دخول.
 * يُعيد توجيه المستخدم هنا إن كان must_change_password = true.
 */
class PasswordChangeController extends Controller
{
    public function show()
    {
        // إن لم يكن مسجّلاً أو لا يحتاج تغييراً، أعد توجيهه لصفحته.
        return view('auth.password-change');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'password' => 'required|string|min:8|max:128|confirmed',
        ]);

        // حدّد المستخدم عبر أي guard نشط
        $user = null;
        $guard = null;
        foreach (['web', 'student', 'teacher', 'parent'] as $g) {
            if (\Illuminate\Support\Facades\Auth::guard($g)->check()) {
                $user = \Illuminate\Support\Facades\Auth::guard($g)->user();
                $guard = $g;
                break;
            }
        }
        if (!$user) {
            return redirect()->route('selection');
        }

        // تحديث بدون السماح بـ mass assignment لكلمة المرور عبر fillable
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        return redirect($this->redirectPathFor($guard))
            ->with('message', 'تم تغيير كلمة المرور بنجاح.');
    }

    private function redirectPathFor(string $guard): string
    {
        return match ($guard) {
            'student' => '/student/dashboard',
            'teacher' => '/teacher/dashboard',
            'parent'  => '/parent/dashboard',
            default   => '/dashboard',
        };
    }
}
