<?php

namespace App\Http\Traits;

use App\Providers\RouteServiceProvider;

trait AuthTrait
{
    public function chekGuard($request){

        if($request->type == 'student'){
            $guardName= 'student';
        }
        elseif ($request->type == 'parent'){
            $guardName= 'parent';
        }
        elseif ($request->type == 'teacher'){
            $guardName= 'teacher';
        }
        else{
            $guardName= 'web';
        }
        return $guardName;
    }

    public function redirect($request){

        // قاعدة 4: استخدام أسماء الراوتات (تُولّد الرابط المُحلَّل بالـlocale تلقائياً)
        // بدل المسارات الخام (مثل '/student/dashboard') التي كانت تُسبب HTTP 405
        // لأن الراوتات مُسجَّلة تحت prefix اللغة (ar/en) ولا تُطابق المسار الخام.
        $fallbacks = [
            'student' => 'dashboard.Students',
            'parent'  => 'dashboard.parents',
            'teacher' => 'dashboard.teachers',
        ];
        $type = $request->type;
        $fallback = $fallbacks[$type] ?? 'dashboard';

        return redirect()->intended(route($fallback));
    }
}
