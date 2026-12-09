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

        // النطاق الرئيسي (= الوكالة/المركز): اربط سياق الدخول بالمدرسة الافتراضية
        // (slug='default') دائماً، حتى لا تبقى جلسة عالقة بمدرسة أخرى (مثلاً دخول
        // سابق لرابط مدرسة فرعية) فيُسجَّل super_admin في مدرسة خطأ. روابط المدارس
        // الفرعية /{slug}/login/{type} تضبط سياقها بنفسها عبر SchoolController.
        $agency = \App\Models\Tenant::where('is_active', true)->where('slug', 'default')->first();
        if ($agency) {
            session(['tenant_id' => $agency->id]);
            app(\App\Services\TenantContext::class)->set($agency->id);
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

        $guard = $this->chekGuard($request);

        // Postgres حسّاس لحالة الأحرف في المقارنة '='، فلو خُزّن البريد بأحرف كبيرة
        // (مثل Almorish@gmail.com) ودخله المستخدم بأحرف صغيرة، فشل البحث → رسالة
        // "كلمة المرور غير صحيحة" رغم صحتها. نحلّ المستخدم ببحث غير حساس للأحرف،
        // ثم نتحقق من كلمة المرور ونسجّل الدخول يدوياً (يعمل لكل الـguards).
        $models = [
            'web'     => \App\Models\User::class,
            'student' => \App\Models\Student::class,
            'teacher' => \App\Models\Teacher::class,
            'parent'  => \App\Models\My_Parent::class,
        ];
        $modelClass = $models[$guard] ?? \App\Models\User::class;

        // الحقول المختلفة بين الـguards: الـweb له username+email، والباقي email فقط.
        $loginCol = ($guard === 'web' && $field === 'username') ? 'username' : 'email';
        $query = $modelClass::withoutGlobalScope('tenant')
            ->whereRaw('LOWER(' . $loginCol . ') = ?', [mb_strtolower($login, 'UTF-8')]);
        // الحسابات المرتبطة بكلمة المرور فقط (تجاهل السجلات الناقصة).
        $u = $query->whereNotNull('password')->where('password', '!=', '')->first();

        if ($guard === 'web' && $u) {
            if (!$u->is_active) {
                return redirect()->back()->with('message', 'هذا الحساب متوقف. تواصل مع المدير العام.');
            }
            // اربط سياق الجلسة بمدرسة المستخدم نفسها دائماً — المستخدم هو المرجع
            // لمدرسته. سابقاً كان يُرفض الدخول إذا خالفت session('tenant_id') مدرسة
            // المستخدم، لكن تبويبات الدخول العامة /login/{type} كانت تُصفّر الجلسة
            // إلى المدرسة الافتراضية فيُجمَّد دخول مديري/مستخدمي المدارس الفرعية
            // (رسالة «هذا الحساب لا ينتمي إلى هذه المدرسة»). الآن نضبط الجلسة على
            // مدرسة المستخدم، فيدخل مدرسته أياً كان رابط الدخول المستخدم.
            if ($u->role !== 'super_admin') {
                if ($u->tenant_id === null) {
                    return redirect()->back()->with('message', 'هذا الحساب غير مرتبط بمدرسة. تواصل مع المدير العام.');
                }
                session(['tenant_id' => $u->tenant_id]);
                app(\App\Services\TenantContext::class)->set($u->tenant_id);
            }
        }

        if ($u && \Illuminate\Support\Facades\Hash::check($credentials['password'], $u->password)) {
            Auth::guard($guard)->login($u, false);
            $request->session()->regenerate();

            // قاعدة 5: إجبار تغيير كلمة المرور المؤقتة عند أول دخول.
            if (isset($u->must_change_password) && $u->must_change_password) {
                return redirect()->route('password.change.show');
            }

            return $this->redirect($request);
        }

        return redirect()->back()->with('message', 'اسم الدخول أو كلمة المرور غير صحيحة');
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
