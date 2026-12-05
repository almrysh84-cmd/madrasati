<?php

/**
 * Vercel serverless entrypoint for the Laravel application.
 *
 * Vercel only treats files inside `api/` as serverless functions, so the
 * Laravel front controller lives here instead of `public/index.php`. The
 * relative paths below (`../vendor`, `../bootstrap`) resolve to the project
 * root because `api/` sits at the same depth as `public/`.
 */

// Capture PHP FATALS (OOM / recursion / undefined function) that kill the
// process BEFORE Laravel's exception handler can run — these surface as an
// empty HTTP 500 with nothing in error_log. Write the fatal to Neon so the
// cause can be diagnosed without guessing. Uses raw pgsql PDO. Temporary.
register_shutdown_function(function () {
    $e = error_get_last();
    if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }
    try {
        $h = getenv('DB_HOST'); if (!$h) { return; }
        $dsn = 'pgsql:host=' . $h . ';port=' . (getenv('DB_PORT') ?: '5432')
             . ';dbname=' . getenv('DB_DATABASE') . ';sslmode=require;connect_timeout=5';
        $pdo = new \PDO($dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE TABLE IF NOT EXISTS error_log (id SERIAL PRIMARY KEY, msg TEXT, file VARCHAR(255), line INT, cls VARCHAR(255), url VARCHAR(255), ts VARCHAR(40))");
        $st = $pdo->prepare("INSERT INTO error_log (msg, file, line, cls, url, ts) VALUES (?, ?, ?, ?, ?, ?)");
        $st->execute([
            mb_substr($e['message'], 0, 1000),
            mb_substr($e['file'], 0, 255),
            $e['line'],
            'PHP_FATAL',
            mb_substr($_SERVER['REQUEST_URI'] ?? '', 0, 255),
            date('Y-m-d H:i:s'),
        ]);
    } catch (\Throwable $ex) { /* never throw from shutdown */ }
});

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
