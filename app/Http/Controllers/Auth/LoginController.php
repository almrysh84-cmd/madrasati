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

        $credentials = $request->validate([
            'email'    => 'required|string|max:120',
            'password' => 'required|string|max:128',
        ]);

        // قاعدة 4: تسجيل الدخول باسم الدخول المتسلسل أو البريد (توافق الحسابات الحالية).
        // نحدد حقل المطابقة بحسب شكل القيمة.
        $login = trim($credentials['email']);
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $creds = [$field => $login, 'password' => $credentials['password']];

        $guard = $this->chekGuard($request);

        // منع دخول حسابات الإدارة المتوقفة (is_active=false) + التحقق من انتماء
        // المستخدم للمدرسة التي يحاول الدخول منها (session('tenant_id') يُضبط عند
        // فتح /school/{slug}/login/{type}). يمنع مدير مدرسة من الدخول بمدرسة غير مدرسته.
        if ($guard === 'web') {
            $u = \App\Models\User::withoutGlobalScope('tenant')
                ->where($field, $login)->first();
            if ($u && !$u->is_active) {
                return redirect()->back()->with('message', 'هذا الحساب متوقف. تواصل مع المدير العام.');
            }
            $sessionTenant = session('tenant_id');
            // super_admin يجتاز (يدير كل المدارس). وإلا يلزم تطابق tenant_id.
            if ($u && $u->role !== 'super_admin' && $sessionTenant !== null
                && (int) $u->tenant_id !== (int) $sessionTenant) {
                return redirect()->back()->with('message', 'هذا الحساب لا ينتمي إلى هذه المدرسة.');
            }
        }

        if (Auth::guard($guard)->attempt($creds)) {
            $request->session()->regenerate();

            // قاعدة 5: إجبار تغيير كلمة المرور المؤقتة عند أول دخول.
            $user = Auth::guard($guard)->user();
            if ($user && isset($user->must_change_password) && $user->must_change_password) {
                return redirect()->route('password.change.show');
            }

            return $this->redirect($request);
        }
        else {
            return redirect()->back()->with('message', 'اسم الدخول أو كلمة المرور غير صحيحة');
        }
    }

    public function logout(Request $request, $type)
    {
        // Map 'admin' to 'web' guard since there is no separate admin guard.
        $guard = ($type === 'admin') ? 'web' : $type;

        // التقط رابط المدرسة التي كان فيها المستخدم فعلياً قبل الخروج، لنُعده إليها
        // (لا إلى لوحة القيادة المركزية) — يحافظ على استقلال روابط المدارس.
        // نعتمد session('tenant_id') لأنها تعكس المدرسة التي دخلها/بدّل إليها
        // (حتى لو كان super_admin أصلُه في 'default')، ونسقط إلى tenant المستخدم.
        $user = Auth::guard($guard)->user();
        $tenantId = session('tenant_id') ?: ($user->tenant_id ?? null);
        $slug = null;
        if ($tenantId) {
            $tenant = \App\Models\Tenant::find($tenantId);
            $slug = $tenant?->slug;
        }

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // إن كانت له مدرسة محددة (غير الافتراضية)، عُده لصفحتها بالرابط المختصر.
        if ($slug && $slug !== 'default') {
            return redirect('/' . $slug);
        }
        return redirect('/');
    }

    /**
     * Get the redirect path for a given guard type.
     */
    protected function getRedirectPath($type)
    {
        // رابط مُحلَّل باللغة (ar/en) عبر LaravelLocalization — route() يُولّد المسار
        // الخام (بدون prefix اللغة) في سياق لا يكون فيه locale مضبوطاً → HTTP 405.
        $locale = \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getCurrentLocale() ?: 'ar';
        $path = match ($type) {
            'student' => '/student/dashboard',
            'teacher' => '/teacher/dashboard',
            'parent'  => '/parent/dashboard',
            default   => '/dashboard',
        };
        return \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getLocalizedURL($locale, $path);
    }


}
