<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * SchoolController — إدارة المدارس (Feature 13: Multi-School).
 *
 * متاح فقط لـsuper_admin (route middleware role:super_admin).
 * يمكنه: إنشاء مدرسة جديدة بتفاصيلها وشعارها، تعديلها، تفعيل/إيقاف،
 * وإنشاء حساب مدير للمدرسة، وتبديل المدرسة الحالية للمعاينة.
 */
class SchoolController extends Controller
{
    public function __construct(private TenantManager $tenants) {}

    /** قائمة المدارس. */
    public function index()
    {
        $schools = Tenant::orderByDesc('id')->paginate(15);
        return view('pages.schools.index', compact('schools'));
    }

    /** نموذج إنشاء مدرسة. */
    public function create()
    {
        return view('pages.schools.create');
    }

    /** حفظ مدرسة جديدة (+ حساب مدير اختياري). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:120',
            'slug'         => 'nullable|string|max:60|unique:tenants,slug',
            'domain'       => 'nullable|string|max:120|unique:tenants,domain',
            'email'        => 'required|email|max:120|unique:tenants,email',
            'phone'        => 'nullable|string|max:30',
            'address'      => 'nullable|string|max:200',
            'logo'         => 'nullable|image|max:2048',
            'plan'         => 'nullable|in:free,pro,enterprise',
            'tagline'      => 'nullable|string|max:120',
            // حساب مدير المدرسة (اختياري)
            'admin_name'     => 'nullable|string|max:120',
            'admin_email'    => 'nullable|email|max:120|unique:users,email',
            'admin_password' => 'nullable|string|min:6',
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('schools', 'public');
        }

        $school = Tenant::create([
            'name'    => $data['name'],
            'slug'    => $slug,
            'domain'  => $data['domain'] ?? null,
            'email'   => $data['email'],
            'phone'   => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'logo'    => $logoPath,
            'plan'    => $data['plan'] ?? 'free',
            'is_active' => true,
            'settings' => ['tagline' => $data['tagline'] ?? 'نظام إدارة مدرسية متكامل'],
        ]);

        // إنشاء حساب مدير للمدرسة إن طُلب
        if (!empty($data['admin_email'])) {
            \App\Models\User::create([
                'name'       => $data['admin_name'] ?? 'مدير ' . $school->name,
                'email'      => $data['admin_email'],
                'password'   => Hash::make($data['admin_password'] ?? '12345678'),
                'role'       => 'admin',
                'tenant_id'  => $school->id,
                'is_active'  => true,
            ]);
        }

        // رابط المدرسة الخاص (يُعرض للمدير ليشاركه مع موظفي المدرسة)
        $schoolLink = url('/school/' . $school->slug);

        return redirect()->route('schools.index')
            ->with('message', 'تم إنشاء المدرسة «' . $school->name . '» بنجاح. رابط المدرسة الخاص: ' . $schoolLink);
    }

    /** نموذج تعديل مدرسة. */
    public function edit(Tenant $school)
    {
        return view('pages.schools.edit', compact('school'));
    }

    /** تحديث مدرسة. */
    public function update(Request $request, Tenant $school)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:120',
            'slug'    => 'nullable|string|max:60|unique:tenants,slug,' . $school->id,
            'domain'  => 'nullable|string|max:120|unique:tenants,domain,' . $school->id,
            'email'   => 'required|email|max:120|unique:tenants,email,' . $school->id,
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string|max:200',
            'logo'    => 'nullable|image|max:2048',
            'plan'    => 'nullable|in:free,pro,enterprise',
            'tagline' => 'nullable|string|max:120',
        ]);

        if ($request->hasFile('logo')) {
            if ($school->logo) { Storage::disk('public')->delete($school->logo); }
            $data['logo'] = $request->file('logo')->store('schools', 'public');
        }
        $settings = is_array($school->settings) ? $school->settings : [];
        $settings['tagline'] = $data['tagline'] ?? ($settings['tagline'] ?? null);
        $data['settings'] = $settings;
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        $school->update($data);

        return redirect()->route('schools.index')
            ->with('message', 'تم تحديث بيانات المدرسة بنجاح.');
    }

    /** تفعيل/إيقاف مدرسة. */
    public function toggle(Tenant $school)
    {
        $school->update(['is_active' => !$school->is_active]);
        return back()->with('message', $school->is_active ? 'تم تفعيل المدرسة.' : 'تم إيقاف المدرسة.');
    }

    /** تبديل المدرسة الحالية (لـsuper_admin للمعاينة). */
    public function switch(Tenant $school)
    {
        $this->tenants->switchTo($school->id);
        return redirect()->route('dashboard')->with('message', 'تتم المعاينة الآن باسم: ' . $school->name);
    }

    /**
     * صفحة المدرسة العامة: /school/{slug}
     * يراها أي زائر (بلا تسجيل دخول) — تعرض اسم المدرسة وشعارها ووصفها
     * وأزرار الدخول لكل الأدوار ضمن سياق هذه المدرسة فقط.
     * TenantManager.slugFromPath() يكون قد حلّ الـtenant وضبط session('tenant_id').
     */
    public function landing(string $slug)
    {
        $school = Tenant::where('is_active', true)->where('slug', $slug)->first();
        if (!$school) {
            abort(404, 'المدرسة غير موجودة أو غير مفعّلة.');
        }
        // ثبّت سياق المدرسة في الجلسة صراحةً (يضمن عمل بقية الطلبات ضمنها).
        $this->tenants->switchTo($school->id);
        $loginBase = url('/school/' . $school->slug . '/login');
        return view('pages.schools.landing', compact('school', 'loginBase'));
    }

    /**
     * نموذج الدخول الخاص بمدرسة: /school/{slug}/login/{type}
     * يعيد استخدام view الدخول الموحّد auth.login بعد تثبيت سياق المدرسة.
     * الإرسال يذهب إلى POST /login الموحّد (مع type) فيعمل ضمن نطاق المدرسة.
     */
    public function loginForm(string $slug, string $type)
    {
        $school = Tenant::where('is_active', true)->where('slug', $slug)->first();
        if (!$school) {
            abort(404, 'المدرسة غير موجودة أو غير مفعّلة.');
        }
        $this->tenants->switchTo($school->id);
        $loginType = in_array($type, ['admin', 'teacher', 'student', 'parent']) ? $type : 'admin';
        return view('auth.login', ['type' => $loginType]);
    }
}
