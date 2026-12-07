<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * CommandCenter — يقيّد الوصول إلى مركز القيادة والإشراف فقط.
 *
 * المدرسة الافتراضية (slug = 'default') هي مركز القيادة. بعض الصلاحيات المركزية
 * (إدارة المستخدمين والصلاحيات، إدارة المدارس، ...) يجب ألا تظهر/تعمل إلا من
 * داخل هذا المركز، حتى لو كان المستخدم super_admin. هكذا يبقى التحكم كاملاً
 * ومتركّزاً من المدرسة الافتراضية فقط، ولا يستطيع مديرو المدارس الأخرى أو
 * أي عضو رؤية هذه الأقسام أو تشغيلها.
 *
 * الاستخدام:
 *   Route::middleware(['auth', 'role:super_admin', 'command.center'])->group(...)
 *
 * يفترض أن SetCurrentTenant (وسيط مجموعة web) سبق وأن ضبط tenant() الحالي.
 */
class CommandCenter
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = tenant();

        // لا يُسمح إلا داخل المدرسة الافتراضية (مركز القيادة، slug='default').
        if (!$tenant || $tenant->slug !== 'default') {
            abort(403, 'هذا القسم متاح فقط من مركز القيادة (المدرسة الافتراضية).');
        }

        return $next($request);
    }
}
