<?php

namespace App\Http\Middleware;

use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;

/**
 * SetCurrentTenant — يُنفّذ على كل طلبات الـweb:
 *  يحلّ المدرسة الحالية ويخزّنها في الجلسة (session('tenant_id'))
 *  لتستخدمها الـBlades و trait BelongsToTenant.
 *
 * يُسجَّل في وسطاء مجموعة 'web' بعد StartSession.
 */
class SetCurrentTenant
{
    public function __construct(private TenantManager $tenants) {}

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->tenants->current();

        // اضبط سياق المدرسة للطلب الحالي (يقرأه trait BelongsToTenant).
        // هذا المصدر الوحيد الموثوق للـscope؛ الجلسة تُستخدم فقط للاستمرار بين
        // الطلبات ضمن نفس الجلسة.
        $ctx = app(\App\Services\TenantContext::class);
        if ($tenant) {
            $ctx->set($tenant->id);
            session(['tenant_id' => $tenant->id]);
        } else {
            // بلا tenant موثوق → اترك السياق null → الـscope fail-closed.
            $ctx->clear();
        }

        // إتاحة الوصول من الـview بسهولة عبر helper tenant()
        app()->instance('current.tenant', $tenant);

        return $next($request);
    }
}
