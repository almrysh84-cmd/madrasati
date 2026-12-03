<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Traits\AuthTrait;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{


    //use AuthenticatesUsers;
    use AuthTrait;

    // Note: The 'guest' middleware is intentionally NOT applied here.
    // The default RedirectIfAuthenticated checks ALL guards (web, student,
    // teacher, parent). If a user is logged in as a teacher and tries to
    // access /login/student, the guest middleware redirects them to the
    // teacher dashboard instead of showing the student login form.
    // We handle the "already logged in" check manually in loginForm() so
    // that switching between user types works correctly.

    public function loginForm($type)
    {
        // Map 'admin' to 'web' guard since there is no separate admin guard.
        // The admin user model (App\Models\User) is served by the 'web' guard.
        $guard = ($type === 'admin') ? 'web' : $type;

        // If the user is already logged in with the SAME guard type they're
        // trying to access, redirect them to their dashboard. Otherwise
        // (e.g. logged in as teacher but accessing student login), show the
        // login form so they can switch.
        if (Auth::guard($guard)->check()) {
            return redirect()->intended($this->getRedirectPath($type));
        }

        return view('auth.login', compact('type'));
    }

    public function login(Request $request)
    {
        // Log out all other guards before attempting a new login so that
        // switching from one user type to another works cleanly.
        foreach (['web', 'student', 'teacher', 'parent'] as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        // منع دخول حسابات الإدارة المتوقفة (is_active=false) من قِبَل super_admin
        if ($this->chekGuard($request) === 'web') {
            $u = \App\Models\User::withoutGlobalScope('tenant')->where('email', $request->email)->first();
            if ($u && !$u->is_active) {
                return redirect()->back()->with('message', 'هذا الحساب متوقف. تواصل مع المدير العام.');
            }
        }

        if (Auth::guard($this->chekGuard($request))->attempt(['email' => $request->email, 'password' => $request->password])) {
            $request->session()->regenerate();
            return $this->redirect($request);
        }
        else {
            // P0-11 fix: corrected broken Arabic login error message
            return redirect()->back()->with('message', 'اسم المستخدم أو كلمة المرور غير صحيحة');
        }
    }

    public function logout(Request $request, $type)
    {
        // Map 'admin' to 'web' guard since there is no separate admin guard.
        $guard = ($type === 'admin') ? 'web' : $type;
        Auth::guard($guard)->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Get the redirect path for a given guard type.
     */
    protected function getRedirectPath($type)
    {
        switch ($type) {
            case 'student':
                return RouteServiceProvider::STUDENT;
            case 'teacher':
                return RouteServiceProvider::TEACHER;
            case 'parent':
                return RouteServiceProvider::PARENT;
            default:
                return RouteServiceProvider::HOME;
        }
    }


}
