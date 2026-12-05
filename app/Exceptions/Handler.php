<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        // Log exceptions to an `error_log` DB table for remote visibility
        // (APP_DEBUG=false hides messages; runtime logs aren't exposed on Vercel).
        // Uses Laravel's default connection so it works on BOTH mysql AND pgsql
        // (Neon). The previous raw `mysql:` PDO connection hung when the app was
        // on Postgres, hanging every request that threw any exception.
        // Fully guarded — never throws, never hangs (connect_timeout is set).
        $this->reportable(function (Throwable $e) {
            try {
                $driver = \DB::getDriverName();
                $conn = \DB::connection();
                if ($driver === 'mysql') {
                    $conn->statement("CREATE TABLE IF NOT EXISTS error_log (id INT AUTO_INCREMENT PRIMARY KEY, msg TEXT, file VARCHAR(255), line INT, cls VARCHAR(255), url VARCHAR(255), ts VARCHAR(40))");
                } else {
                    $conn->statement("CREATE TABLE IF NOT EXISTS error_log (id SERIAL PRIMARY KEY, msg TEXT, file VARCHAR(255), line INT, cls VARCHAR(255), url VARCHAR(255), ts VARCHAR(40))");
                }
                \DB::table('error_log')->insert([
                    'msg'  => mb_substr($e->getMessage(), 0, 1000),
                    'file' => mb_substr($e->getFile(), 0, 255),
                    'line' => $e->getLine(),
                    'cls'  => get_class($e),
                    'url'  => mb_substr(request()->fullUrl(), 0, 255),
                    'ts'   => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $ex) {
                // never let the logger itself throw
            }
        })->stop(false); // also let Laravel's default file logger run
    }
}
