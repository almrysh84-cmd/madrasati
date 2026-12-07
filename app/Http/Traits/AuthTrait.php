<?php

namespace App\Http\Traits;

use App\Providers\RouteServiceProvider;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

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

        // إعادة التوجيه للوحة المناسبة برابط مُحلَّل باللغة (ar/en). نستخدم
        // LaravelLocalization::getLocalizedURL لأن route() يُولّد المسار الخام
        // (بدون prefix اللغة) في سياق POST /login، ما يُسبب HTTP 405 على اللوحة.
        $locale = LaravelLocalization::getCurrentLocale() ?: 'ar';
        $paths = [
            'student' => '/student/dashboard',
            'parent'  => '/parent/dashboard',
            'teacher' => '/teacher/dashboard',
        ];
        $path = $paths[$request->type] ?? '/dashboard';

        return redirect()->intended(LaravelLocalization::getLocalizedURL($locale, $path));
    }
}
