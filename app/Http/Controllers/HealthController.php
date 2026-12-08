<?php

namespace App\Http\Controllers;

/**
 * فحص حيوية النظام — بديل خفيف لكلوجر المسار /health (يطابق route:cache).
 */
class HealthController extends Controller
{
    public function __invoke()
    {
        return response('ok', 200)->header('Content-Type', 'text/plain');
    }
}
