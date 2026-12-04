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
    private const ROLES = ['admin' => 'مدير مدرسة', 'super_admin' => 'مدير عام'];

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
        return view('pages.users.create', compact('schools') + ['roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:120|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role'     => 'required|in:admin,super_admin',
            'tenant_id'=> 'nullable|exists:tenants,id',
        ]);

        User::withoutGlobalScope('tenant')->create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'role'       => $data['role'],
            'tenant_id'  => $data['role'] === 'super_admin' ? null : ($data['tenant_id'] ?? null),
            'is_active'  => true,
        ]);

        return redirect()->route('users.index')->with('message', 'تم إنشاء الحساب ومنح الدور بنجاح.');
    }

    public function edit(User $user)
    {
        $schools = Tenant::orderBy('name')->pluck('name', 'id');
        return view('pages.users.edit', compact('user', 'schools') + ['roles' => self::ROLES]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:120',
            'email'     => 'required|email|max:120|unique:users,email,' . $user->id,
            'role'      => 'required|in:admin,super_admin',
            'tenant_id' => 'nullable|exists:tenants,id',
        ]);

        // منع demote النفس (super_admin يُسقط صلاحيته عن نفسه بالخطأ)
        if (auth()->id() === $user->id && $data['role'] !== 'super_admin') {
            return back()->with('message', 'لا يمكنك تخفيض صلاحية حسابك الحالي.');
        }

        $data['tenant_id'] = $data['role'] === 'super_admin' ? null : ($data['tenant_id'] ?? null);
        $user->withoutGlobalScope('tenant')->fill($data)->save();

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
