<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * SetApiTenant — يضبط سياق المدرسة (tenant) لطلبات REST API بعد مصادقة Sanctum.
 *
 * الـweb يعتمد على SetCurrentTenant (يقرأ الجلسة)، أما الـAPI فبلا جلسة فيبقى
 * TenantContext فارغاً → الـBelongsToTenant scope يعمل fail-closed (1=0) → نتائج فارغة.
 * هذا الوسيط يُضبَط بعد auth:sanctum فيقرأ tenant_id من المستخدم المُصادَق عليه.
 */
class SetApiTenant
{
    public function handle(Request $request, Closure $next)
    {
        $ctx = app(TenantContext::class);
        if ($ctx->id() === null) {
            foreach (['sanctum', 'web', 'teacher', 'student', 'parent'] as $guard) {
                $user = Auth::guard($guard)->user();
                if ($user && isset($user->tenant_id)) {
                    $ctx->set((int) $user->tenant_id);
                    break;
                }
            }
        }
        return $next($request);
    }
}
