<?php

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all of the various parts.
|
*/

// On Vercel the project filesystem is read-only, so use the subclass that
// redirects bootstrap/cache to /tmp. Otherwise use the stock Application.
if (getenv('VERCEL') || getenv('VERCEL_ENV')) {
    $app = new App\VercelApplication($_ENV['APP_BASE_PATH'] ?? dirname(__DIR__));
} else {
    $app = new Illuminate\Foundation\Application($_ENV['APP_BASE_PATH'] ?? dirname(__DIR__));
}

/*
|--------------------------------------------------------------------------
| Vercel: redirect storage to /tmp (read-only filesystem otherwise)
|--------------------------------------------------------------------------
| On Vercel serverless functions the only writable directory is /tmp.
| Laravel needs writable storage for compiled views, cache, logs, etc.
| /tmp is ephemeral per invocation, so we recreate the tree on each boot.
*/
if (getenv('VERCEL') || getenv('VERCEL_ENV')) {
    $tmpStorage = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/madrasati-storage';
    foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs', 'app/public'] as $sub) {
        @mkdir($tmpStorage . '/' . $sub, 0775, true);
    }
    $app->useStoragePath($tmpStorage);
}

/*
|--------------------------------------------------------------------------
| Bind Important Interfaces
|--------------------------------------------------------------------------
|
| Next, we need to bind some important interfaces into the container so
| we will be able to resolve them when needed. The kernels serve the
| incoming requests to this application from both the web and CLI.
|
*/

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

/*
|--------------------------------------------------------------------------
| Return The Application
|--------------------------------------------------------------------------
|
| This script returns the application instance. The instance is given to
| the calling script so we can separate the building of the instances
| from the actual running of the application and sending responses.
|
*/

return $app;
