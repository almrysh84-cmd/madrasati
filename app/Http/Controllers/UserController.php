<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * UserController — لوحة إدارة المستخدمين والصلاحيات (Feature 13).
 *
 * متاح فقط لـsuper_admin. يتيح:
 *  - عرض كل حسابات الإدارة (عبر كل المدارس) مع فلترة بالمدرسة/الدور/بحث.
 *  - إنشاء حساب جديد ومنحه دوراً (super_admin / admin) وربطه بمدرسة.
 *  - تعديل الاسم/البريد/الدور/المدرسة.
 *  - تفعيل/إيقاف الحساب، إعادة تعيين كلمة المرور، حذف الحساب.
 *
 * ملاحظة: استعلامات User تستخدم withoutGlobalScope('tenant') ليرى super_admin
 * كل المستخدمين عبر كل المدارس (سواء بدّل مدرسة أم لا).
 */
class UserController extends Controller
{
    // school_deputy: نائب مدير مدرسة — صلاحيات تشغيلية محدودة، مرتبط بمدرسة واحدة،
    // لا يملك إدارة أدوار أعلى/إنشاء مدارس/إعدادات مركزية.
    private const ROLES = [
        'admin'          => 'مدير مدرسة',
        'school_deputy'  => 'نائب مدير مدرسة',
        'super_admin'    => 'مدير عام',
    ];

    /** مفاتيح الصلاحيات القابلة للتحديد لكل مدير/مستخدم (super_admin يتجاوزها). */
    public const PERMISSIONS = [
        'students'      => 'إدارة الطلاب',
        'teachers'      => 'إدارة المعلمين',
        'parents'       => 'إدارة أولياء الأمور',
        'subjects'      => 'إدارة المواد',
        'grades'        => 'إدارة الصفوف والفصول',
        'fees'          => 'إدارة الرسوم',
        'quizzes'       => 'إدارة الاختبارات',
        'attendance'    => 'إدارة الحضور',
        'library'       => 'إدارة المكتبة',
        'announcements' => 'إدارة الإعلانات',
        'settings'      => 'إدارة الإعدادات',
        'reports'       => 'التقارير والإحصائيات',
    ];

    public function index(Request $request)
    {
        $q = User::withoutGlobalScope('tenant')->with('tenant')->latest();

        if ($s = $request->get('q')) {
            $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%");
        }
        if ($tid = $request->get('tenant_id')) {
            $q->where('tenant_id', $tid);
        }
        if ($role = $request->get('role')) {
            $q->where('role', $role);
        }

        $users    = $q->paginate(20)->appends($request->only('q', 'tenant_id', 'role'));
        $schools  = Tenant::orderBy('name')->pluck('name', 'id');

        return view('pages.users.index', compact('users', 'schools') + ['roles' => self::ROLES]);
    }

    public function create()
    {
        $schools = Tenant::orderBy('name')->pluck('name', 'id');
        return view('pages.users.create', compact('schools') + ['roles' => self::ROLES, 'permissions' => self::PERMISSIONS]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'email'       => 'nullable|email|max:120|unique:users,email',
            'password'    => 'nullable|string|min:6|max:128|confirmed',
            'role'        => 'required|in:admin,school_deputy,super_admin',
            'tenant_id'   => 'nullable|exists:tenants,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_keys(self::PERMISSIONS)),
        ]);

        // school_deputy و admin يجب ربطهما بمدرسة واحدة. super_admin بلا مدرسة.
        $role = $data['role'];
        $tenantId = $role === 'super_admin' ? null : ($data['tenant_id'] ?? null);
        if (in_array($role, ['admin', 'school_deputy'], true) && !$tenantId) {
            return back()->withErrors(['tenant_id' => 'يجب ربط مدير/نائب المدرسة بمدرسة واحدة.'])->withInput();
        }

        // قاعدة 4 و 5: توليد اسم دخول + بريد اصطناعي + كلمة مرور مؤقتة عند الحاجة.
        $identity = app(\App\Services\AccountIdentityService::class);
        $email = $data['email'] ?? null;
        $plain = $data['password'] ?? null;
        $username = null;
        $mustChange = false;
        if ($tenantId && ($email === null || $plain === null)) {
            [$username, $syntheticEmail] = $identity->generateForTenant($tenantId, 'user');
            if ($email === null) { $email = $syntheticEmail; }
            if ($plain === null) {
                $plain = $identity->generateTempPassword();
                $mustChange = true;
            }
        }

        $user = User::withoutGlobalScope('tenant')->create([
            'name'                 => $data['name'],
            'email'                => $email,
            'password'             => Hash::make($plain ?? 'changeme-now-please-change-this'),
            'username'             => $username,
            'must_change_password' => $mustChange,
            'role'                 => $role,
            'is_active'            => true,
            'permissions'          => $role === 'super_admin' ? null : ($data['permissions'] ?? null),
        ]);
        // tenant_id محميّ (غير fillable) → نضبطه صراحةً لمنع تزوير المدرسة.
        $user->tenant_id = $tenantId;
        $user->save();

        $msg = 'تم إنشاء الحساب ومنح الدور بنجاح.';
        if ($username) {
            $msg .= ' اسم الدخول: ' . $username . ' — كلمة المرور المؤقتة: ' . $plain;
        }
        return redirect()->route('users.index')->with('message', $msg);
    }

    public function edit(User $user)
    {
        $schools = Tenant::orderBy('name')->pluck('name', 'id');
        return view('pages.users.edit', compact('user', 'schools') + ['roles' => self::ROLES, 'permissions' => self::PERMISSIONS]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'email'       => 'nullable|email|max:120|unique:users,email,' . $user->id,
            'role'        => 'required|in:admin,school_deputy,super_admin',
            'tenant_id'   => 'nullable|exists:tenants,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:' . implode(',', array_keys(self::PERMISSIONS)),
        ]);

        // منع demote النفس (super_admin يُسقط صلاحيته عن نفسه بالخطأ)
        if (auth()->id() === $user->id && $data['role'] !== 'super_admin') {
            return back()->with('message', 'لا يمكنك تخفيض صلاحية حسابك الحالي.');
        }

        $role = $data['role'];
        $tenantId = $role === 'super_admin' ? null : ($data['tenant_id'] ?? null);
        if (in_array($role, ['admin', 'school_deputy'], true) && !$tenantId) {
            return back()->withErrors(['tenant_id' => 'يجب ربط مدير/نائب المدرسة بمدرسة واحدة.'])->withInput();
        }

        // User لا يستخدم BelongsToTenant (لا scope باسم 'tenant' عليه)، لذا
        // withoutGlobalScope('tenant') يُرجع Builder لا الموديل، وforceFill غير معرّفة
        // على Builder → BadMethodCallException (500). نستدعي forceFill على الموديل مباشرة.
        $user->forceFill([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'role'        => $role,
            'permissions' => $role === 'super_admin' ? null : ($data['permissions'] ?? null),
        ])->save();
        // tenant_id صراحةً (غير fillable)
        $user->tenant_id = $tenantId;
        $user->save();

        return redirect()->route('users.index')->with('message', 'تم تحديث الحساب والصلاحيات.');
    }

    public function toggle(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('message', 'لا يمكنك إيقاف حسابك الحالي.');
        }
        $user->withoutGlobalScope('tenant')->update(['is_active' => !$user->is_active]);
        return back()->with('message', $user->fresh()->is_active ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate(['password' => 'required|string|min:6|confirmed']);
        $user->withoutGlobalScope('tenant')->update(['password' => Hash::make($data['password'])]);
        return back()->with('message', 'تم إعادة تعيين كلمة المرور بنجاح.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('message', 'لا يمكنك حذف حسابك الحالي.');
        }
        $user->withoutGlobalScope('tenant')->delete();
        return back()->with('message', 'تم حذف الحساب.');
    }
}
