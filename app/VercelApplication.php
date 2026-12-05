<?php

namespace App;

use Illuminate\Foundation\Application;

/**
 * Application subclass that redirects the bootstrap/cache directory to /tmp
 * when running on Vercel serverless, where the project filesystem is read-only.
 *
 * Laravel 9 has no `useBootstrapPath()` setter, so we override `bootstrapPath()`.
 * Only the cache subpaths are read/written at runtime; `bootstrap/app.php` is
 * loaded via a hardcoded relative path in api/index.php, so redirecting the
 * base bootstrap path is safe.
 */
class VercelApplication extends Application
{
    public function bootstrapPath($path = '')
    {
        if (getenv('VERCEL') || getenv('VERCEL_ENV')) {
            $base = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/madrasati-bc';
            // Ensure the cache tree exists per invocation (writable, ephemeral).
            @mkdir($base . '/cache', 0775, true);
            return $base . ($path !== '' ? '/' . $path : '');
        }

        return parent::bootstrapPath($path);
    }
}
