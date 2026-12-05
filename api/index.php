<?php

/**
 * Vercel serverless entrypoint for the Laravel application.
 *
 * Vercel only treats files inside `api/` as serverless functions, so the
 * Laravel front controller lives here instead of `public/index.php`. The
 * relative paths below (`../vendor`, `../bootstrap`) resolve to the project
 * root because `api/` sits at the same depth as `public/`.
 */

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
