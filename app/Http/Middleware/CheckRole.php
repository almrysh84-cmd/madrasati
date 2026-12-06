<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * P1-1 fix: Simple role-based access control middleware.
 *
 * Usage in routes:
 *   Route::middleware(['auth', 'role:admin'])->group(...)
 *
 * The 'role' column is added to the users table by the migration
 * 2026_07_16_000010_add_role_to_users_table.php.
 *
 * Default role for existing users is 'admin' (set by the migration),
 * so existing deployments are not locked out.
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect(RouteServiceProvider::HOME);
        }

        $role = $request->user()->role ?? 'admin';

        // super_admin يملك كل الصلاحيات ويتجاوز أي فحص role (إدارة مركزية).
        if ($role === 'super_admin') {
            return $next($request);
        }

        // school_deputy (نائب المدير) يملك صلاحيات تشغيلية مكافئة لـadmin على
        // المسارات التي تتطلب 'admin'، لكنه لا يحقق 'super_admin' (لا إدارة مركزية).
        $effectiveRoles = [$role];
        if ($role === 'school_deputy') {
            $effectiveRoles[] = 'admin';
        }

        $ok = false;
        foreach ($roles as $required) {
            if (in_array($required, $effectiveRoles, true)) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            abort(403, 'غير مصرح لك بالوصول إلى هذه الصفحة');
        }

        return $next($request);
    }
}
