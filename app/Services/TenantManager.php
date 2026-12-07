<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

/**
 * TenantManager — يحلّ المدرسة (tenant) الحالية ويوحّد الوصول إليها.
 *
 * ترتيب الحل:
 *  1) super_admin: يستخدم session('tenant_id') (اختيار يدوي عبر مبدّل المدارس) أو أول مدرسة.
 *  2) مستخدم مسجّل (web/teacher/student/parent): tenant_id الخاص بحسابه.
 *  3) ضيف (صفحة الدخول): من النطاق الفرعي للـhost (nour.domain → slug 'nour').
 *  4) session('tenant_id') إن وُجد.
 *  5) أول مدرسة مفعّلة.
 *
 * يُربط كـsingleton في AppServiceProvider، ويُستدعى من middleware SetCurrentTenant.
 */
class TenantManager
{
    private ?Tenant $current = null;

    public function current(): ?Tenant
    {
        if ($this->current) {
            return $this->current;
        }

        // resolveId() may query the tenants table, which can be missing or the
        // DB unreachable (e.g. before migrate runs on a fresh serverless deploy).
        // Wrap it in the try/catch so a missing tenants table doesn't 500 every
        // request — including the one-shot /vercel-setup route that creates it.
        try {
            $id = $this->resolveId();
            if ($id) {
                $this->current = Tenant::where('is_active', true)->find($id);
            }
            // FAIL-CLOSED: إن لم يُحلّ tenant موثوق، نُرجع null بدل التراجع لأول
            // مدرسة نشطة (الذي كان يُسرب بيانات مدرسة عشوائية عند فقدان السياق).
            // الصفحات العامة (selection/login) لا تعتمد على tenant؛ صفحات المدارس
            // تحلّ slug من الرابط فتضبط session('tenant_id').
            if (!$this->current) {
                $this->current = null;
            }
        } catch (\Throwable $e) {
            // جدول tenants قد لا يكون موجوداً بعد (DB لم يُرحَّل). نُرجع null
            // كي لا يرمي التطبيق 500 عند كل طلب ويفشل فحص الصحة وقت الإقلاع.
            // الترحيل يُطبَّق لاحقاً (entrypoint.sh) فيملأ الجدول.
            $this->current = null;
        }
        return $this->current;
    }

    public function currentId(): ?int
    {
        return $this->current()?->id;
    }

    /** اختيار يدوي للمدرسة (super_admin). */
    public function switchTo(int $tenantId): void
    {
        session(['tenant_id' => $tenantId]);
        $this->current = Tenant::where('is_active', true)->find($tenantId);
    }

    /**
     * استخراج slug من مسار الطلب للروابط الخاصة بكل مدرسة.
     * يطابق: /school/{slug} أو /school/{slug}/login/{type} أو /school/{slug}/...
     */
    public function slugFromPath(): ?string
    {
        $path = trim(request()->getPathInfo(), '/');
        $segments = explode('/', $path);
        // نمط: school/{slug}[/...]
        if (count($segments) >= 2 && $segments[0] === 'school') {
            $slug = $segments[1];
            // تجاهل الكلمات المحجوزة (login, dashboard) إن ظهرت في الموضع الأول
            if (in_array($slug, ['login', 'logout', 'dashboard'], true)) {
                return null;
            }
            return $slug ?: null;
        }
        return null;
    }

    /** للحصول على slug من الـhost الحالي (nour.madrasati.app → nour). */
    public function slugFromHost(): ?string
    {
        $host = request()->getHost();
        $root = config('app.tenant_root_domain', 'madrasati.app');
        // مطابقة النطاق الفرعي إن كان الـhost ينتهي بالـroot ويبدأ بجزء فرعي.
        // النمط: /^(?:(.*)\.)<root>$/i  — مجموعة غير أسيرة للجزء الفرعي + نقطة، ثم root، ثم $.
        if (preg_match('/^(?:(.*)\.)' . preg_quote($root, '/') . '$/i', $host, $m) && !empty($m[1])) {
            $slug = $m[1];
            if ($slug === 'www') { return null; }
            return $slug;
        }
        // نطاق مخصص كامل (domain column)
        return null;
    }

    private function resolveId(): ?int
    {
        // 1) super_admin يتبع اختيار الجلسة
        $u = Auth::guard('web')->user();
        if ($u && isset($u->role) && $u->role === 'super_admin') {
            return session('tenant_id') ?: null;
        }

        // 2) مستخدم مسجّل بأي guard له tenant_id (يشمل sanctum لطلبات REST API)
        foreach (['web', 'teacher', 'student', 'parent', 'sanctum'] as $guard) {
            $user = Auth::guard($guard)->user();
            if ($user && isset($user->tenant_id)) {
                return (int) $user->tenant_id;
            }
        }

        // 3) ضيف: من مسار الرابط الخاص /school/{slug} (Multi-School per-link isolation)
        $pathSlug = $this->slugFromPath();
        if ($pathSlug) {
            $t = Tenant::where('is_active', true)->where('slug', $pathSlug)->first();
            if ($t) {
                // ثبّت في الجلسة حتى تستمر بقية الطلبات ضمن نفس سياق المدرسة
                session(['tenant_id' => $t->id]);
                return $t->id;
            }
        }

        // 3b) ضيف: من النطاق الفرعي
        $slug = $this->slugFromHost();
        if ($slug) {
            $t = Tenant::where('is_active', true)->where('slug', $slug)->first();
            if ($t) { return $t->id; }
        }
        // نطاق مخصص
        $host = request()->getHost();
        $t = Tenant::where('is_active', true)->where('domain', $host)->first();
        if ($t) { return $t->id; }

        // 4) الجلسة
        if (session('tenant_id')) { return (int) session('tenant_id'); }

        // 5) الملاذ الأخير: المدرسة الافتراضية (مركز القيادة، slug='default').
        // النطاق الرئيسي للموقع هو موقع هذه المدرسة افتراضياً، فبدونها يفشل دخول
        // المعلم/ولي الأمر/الطالب عبر /login/{type} (لا يُحلّ tenant → fail-closed
        // → مصادفة فاشلة). هذا الانعكاس محدد ومقصود نحو مدرسة 'default' المعروفة
        // فقط، وليس "أول مدرسة عشوائية"، فلا يُسرب بيانات مدرسة أخرى.
        $t = Tenant::where('is_active', true)->where('slug', 'default')->first();
        if ($t) {
            session(['tenant_id' => $t->id]);
            return $t->id;
        }

        return null;
    }
}
