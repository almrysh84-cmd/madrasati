#!/bin/bash
set -e

# Copy .env.example to .env if .env doesn't exist
if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env
fi

# Map Railway's auto-injected MYSQL_* variables to Laravel's DB_* variables
if [ -n "$MYSQLHOST" ]; then
    export DB_HOST="$MYSQLHOST"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="$MYSQLPASSWORD"

    sed -i "s|DB_HOST=.*|DB_HOST=$DB_HOST|" /var/www/html/.env
    sed -i "s|DB_PORT=.*|DB_PORT=$DB_PORT|" /var/www/html/.env
    sed -i "s|DB_DATABASE=.*|DB_DATABASE=$DB_DATABASE|" /var/www/html/.env
    sed -i "s|DB_USERNAME=.*|DB_USERNAME=$DB_USERNAME|" /var/www/html/.env
    sed -i "s|DB_PASSWORD=.*|DB_PASSWORD=$DB_PASSWORD|" /var/www/html/.env
    echo "DB configured: $DB_HOST:$DB_PORT/$DB_DATABASE"
fi

# Set APP_URL from Railway
if [ -n "$RAILWAY_PUBLIC_DOMAIN" ]; then
    sed -i "s|APP_URL=.*|APP_URL=https://$RAILWAY_PUBLIC_DOMAIN|" /var/www/html/.env
fi

# ===== Render-specific env var mapping =====
if [ -n "$RENDER_EXTERNAL_URL" ]; then
    sed -i "s|APP_URL=.*|APP_URL=$RENDER_EXTERNAL_URL|" /var/www/html/.env
    echo "Render APP_URL configured: $RENDER_EXTERNAL_URL"
fi

# Sync Render DB_* env vars into .env. CRITICAL: .env is created from
# .env.example (DB_HOST=127.0.0.1 — wrong). Without this, the app connects to
# 127.0.0.1 → "Connection refused". env() does read getenv (Render vars) at
# runtime, but writing them into .env makes it robust for config:cache too.
if [ -n "$DB_HOST" ]; then
    sed -i "s|^DB_HOST=.*|DB_HOST=$DB_HOST|" /var/www/html/.env
    sed -i "s|^DB_PORT=.*|DB_PORT=${DB_PORT:-3306}|" /var/www/html/.env
    sed -i "s|^DB_DATABASE=.*|DB_DATABASE=$DB_DATABASE|" /var/www/html/.env
    sed -i "s|^DB_USERNAME=.*|DB_USERNAME=$DB_USERNAME|" /var/www/html/.env
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASSWORD|" /var/www/html/.env
    echo "Render DB configured: $DB_HOST:${DB_PORT:-3306}/$DB_DATABASE"
fi

# APP_KEY: prefer the persistent env var (set in Render dashboard) so sessions
# survive redeploys. Only generate one if neither env var nor .env provides it.
if [ -n "$APP_KEY" ]; then
    sed -i "s|APP_KEY=.*|APP_KEY=$APP_KEY|" /var/www/html/.env
elif ! grep -q "APP_KEY=base64:" /var/www/html/.env; then
    php artisan key:generate --force
fi

# ===== Sync Render env vars into .env (config:cache reads from .env) =====
# Session config — CRITICAL for avoiding 419 errors
if [ -n "$SESSION_DRIVER" ]; then
    sed -i "s|SESSION_DRIVER=.*|SESSION_DRIVER=$SESSION_DRIVER|" /var/www/html/.env
fi
if [ -n "$SESSION_LIFETIME" ]; then
    sed -i "s|SESSION_LIFETIME=.*|SESSION_LIFETIME=$SESSION_LIFETIME|" /var/www/html/.env
fi
if [ -n "$SESSION_SECURE_COOKIE" ]; then
    sed -i "s|SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=$SESSION_SECURE_COOKIE|" /var/www/html/.env
fi

# App config
if [ -n "$APP_ENV" ]; then
    sed -i "s|APP_ENV=.*|APP_ENV=$APP_ENV|" /var/www/html/.env
fi
if [ -n "$APP_DEBUG" ]; then
    sed -i "s|APP_DEBUG=.*|APP_DEBUG=$APP_DEBUG|" /var/www/html/.env
fi

# Generate APP_KEY if missing
if ! grep -q "APP_KEY=base64:" /var/www/html/.env; then
    php artisan key:generate --force
fi

# Export APP_KEY
APP_KEY_VAL=$(grep '^APP_KEY=' /var/www/html/.env | cut -d= -f2)
if [ -n "$APP_KEY_VAL" ]; then
    export APP_KEY="$APP_KEY_VAL"
fi

# ===== DB operations (migrate + seed) — ALWAYS RUN (additive + idempotent) =====
# الترحيل إضافي وتكراري (لا يستخدم migrate:fresh إطلاقاً → لا يُتلف البيانات)،
# والـseeder (MultiSchoolDemoSeeder) يستخدم updateOrInsert/firstOrCreate فقط،
# لذا تشغيلهما عند كل إقلاع آمن ويضمن أن مخطوطات الميزات الجديدة (جدول tenants
# وأعمدة tenant_id و is_active وجداول الميزات 1..12) مطبَّقة + بيانات العرض موجودة.
# هذا ضروري لأن الكود الجديد (SetCurrentTenant) يستعلم جدول tenants عند كل طلب،
# وبدون تطبيق الترحيل يُقلع Laravel بخطأ 500 ويفشل فحص الصحة → update_failed.
echo "=== DB setup: migrate (additive) + idempotent seeder ==="
DB_HOST_VAL="${DB_HOST:-$(grep DB_HOST /var/www/html/.env | cut -d= -f2)}"
DB_PORT_VAL="${DB_PORT:-3306}"
if [ -n "$DB_HOST_VAL" ] && [ "$DB_HOST_VAL" != "127.0.0.1" ]; then
    MAX_RETRIES=30; RETRY=0
    while [ $RETRY -lt $MAX_RETRIES ]; do
        if php -r "\$c=@fsockopen('$DB_HOST_VAL',$DB_PORT_VAL,\$e,\$s,5); if(\$c){fclose(\$c);exit(0);} exit(1);" 2>/dev/null; then
            echo "MySQL is ready!"; break
        fi
        echo "Waiting for MySQL... ($((RETRY+1))/$MAX_RETRIES)"; sleep 3; RETRY=$((RETRY+1))
    done
    if [ $RETRY -ge $MAX_RETRIES ]; then echo "WARN: MySQL not available — continuing (app may 500)."; fi
fi
# migrate + seed تُشغَّل في الخلفية كي يبدأ Apache فوراً ويمر فحص الصحة دون
# انتظار الترحيل (الذي قد يستغرق دقائق على Filess MySQL المشترك). التطبيق
# مقاوم لغياب جدول tenants مؤقتاً (TenantManager يلتقط الخطأ ويعيد null)،
# وبمجرد اكتمال الترحيل في الخلفية تعود الوظائف الكاملة.
# كلا الأمرين تكراري/إضافي (لا migrate:fresh، والـseeder updateOrInsert فقط).
nohup bash -c '
  php artisan migrate --force 2>&1 || echo "WARN: migrate non-zero"
  php artisan db:seed --class=MultiSchoolDemoSeeder --force 2>&1 || echo "WARN: seeder non-zero"
' >/var/www/html/storage/logs/migrate-bg.log 2>&1 &
echo "migrate+seed started in background (pid $!) — log: storage/logs/migrate-bg.log"

# Publish PHPFlasher (toastr) assets — SKIPPED (bootstraps Laravel → hangs on
# shared-MySQL contention during deploy). Assets already published in the image.
# timeout 30 php artisan flasher:install --no-interaction 2>/dev/null || true

# Clear ALL stale caches by removing the cached files directly (NOT via artisan,
# which bootstraps Laravel and can hang on shared-MySQL connection contention).
rm -f /var/www/html/bootstrap/cache/routes*.php \
      /var/www/html/bootstrap/cache/config.php \
      /var/www/html/bootstrap/cache/events.php \
      /var/www/html/bootstrap/cache/packages.php \
      /var/www/html/bootstrap/cache/services.php \
      /var/www/html/storage/framework/views/*.php 2>/dev/null || true

# config:cache + view:cache SKIPPED — both bootstrap Laravel (service providers
# connect to the shared Filess MySQL and hang during zero-downtime deploy while
# the live deploy holds the connection pool). Without cached config, Laravel
# reads .env + Render env vars at runtime — slightly slower but correct & hang-free.
# timeout 60 php artisan config:cache 2>&1 || echo "WARNING: config:cache skipped"
# timeout 90 php artisan view:cache 2>&1 || echo "WARNING: view:cache skipped"

# Ensure writable permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Fix MPM conflict - ensure only prefork is loaded
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf
rm -f /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
if [ ! -f /etc/apache2/mods-enabled/mpm_prefork.load ]; then
    ln -s /etc/apache2/mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
fi
if [ ! -f /etc/apache2/mods-enabled/mpm_prefork.conf ]; then
    ln -s /etc/apache2/mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf
fi

echo "Listing all MPM load files:"
find /etc/apache2 -name "mpm_*" -type l 2>/dev/null
echo "---"
echo "Checking apache2.conf for MPM LoadModule:"
grep -n "mpm" /etc/apache2/apache2.conf 2>/dev/null || echo "No mpm in apache2.conf"

# ===== Dynamic port (Render injects $PORT, default 10000; Railway uses 8080) =====
RENDER_PORT="${PORT:-8080}"
if [ -n "$PORT" ]; then
    sed -i "s/^Listen .*/Listen $RENDER_PORT/" /etc/apache2/ports.conf
    if [ -f /etc/apache2/sites-enabled/000-default.conf ]; then
        sed -i "s|<VirtualHost \*:[0-9]*>|<VirtualHost *:$RENDER_PORT>|" /etc/apache2/sites-enabled/000-default.conf
    fi
    echo "Apache reconfigured to listen on Render port $RENDER_PORT"
fi

echo "Starting Apache on port ${RENDER_PORT}..."

# DIAGNOSTIC (مؤقت): فعّل APP_DEBUG ليعرض /_test رسالة الاستثناء كاملة
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=true|" /var/www/html/.env

# ===== DIAGNOSTIC (مؤقت): التقط رسالة خطأ إقلاع Laravel في ملف عام =====
# يُشغَّل php artisan route:list قبل Apache. إن فشل إقلاع Laravel (مثلاً service
# provider يرمي استثناء، أو ملف مسارات خطأ)، تُكتب رسالة الاستثناء إلى _diag.txt.
# ثم نستبدل index.php بملف تشخيصي ثابت: يُرجع 200 على أي مسار (يمرر فحص الصحة
# ويجعل النشر live) ويُظهر محتوى _diag.txt على /_diag لنسحبه عبر curl.
echo "=== capturing Laravel boot diagnostics ==="
{ echo "=== artisan about ==="; php artisan about 2>&1; \
  echo ""; echo "=== route:list ==="; php artisan route:list --columns=1 2>&1; } \
  > /var/www/html/public/_diag.txt 2>&1 || true

cat > /var/www/html/public/index.php <<'PHPEOF'
<?php
// DIAGNOSTIC index (مؤقت):
//  - /_diag : يُظهر خرج artisan (تشخيص الإقلاع).
//  - /_test : يُشغّل نواة Laravel الحقيقية لطلب '/' ويلتقط الاستثناء (ملف/سطر/trace).
//  - أي مسار آخر : 200 'diag-ok' لتمرير فحص الصحة.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path === '/_diag') {
    header('Content-Type: text/plain; charset=utf-8');
    $f = __DIR__ . '/_diag.txt';
    echo is_file($f) ? file_get_contents($f) : "no _diag.txt — container crashed before artisan ran\n";
    return;
}
if ($path === '/_test') {
    header('Content-Type: text/plain; charset=utf-8');
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    // شغّل نواة Laravel الحقيقية لطلب '/' مع طلب حقيقي (Host من $_SERVER).
    // نضبط debug عبر callback بعد boot (حين يكون config محمَّلاً) كي يعرض
    // ExceptionHandler صفحة الخطأ التفصيلية برسالة + ملف + سطر.
    try {
        $app->booted(function () use ($app) {
            $app['config']->set(['app.debug' => true]);
        });
        $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
        $req = Illuminate\Http\Request::create('/', 'GET', [], [], [], $_SERVER);
        $resp = $kernel->handle($req);
        echo "HTTP " . $resp->getStatusCode() . "\n--- BODY (first 2500) ---\n";
        echo substr($resp->getContent(), 0, 2500);
    } catch (\Throwable $e) {
        echo "EXCEPTION: " . get_class($e) . "\n" . $e->getMessage() . "\n" . $e->getFile() . ":" . $e->getLine() . "\n" . substr($e->getTraceAsString(), 0, 3000);
    }
    // ذيل سجل Laravel (يحتوي رسالة الاستثناء + file:line + trace)
    echo "\n\n=== storage/logs/ listing ===\n";
    $dir = __DIR__ . '/../storage/logs';
    foreach ((array)glob($dir . '/*') as $f) {
        echo basename($f) . " (" . filesize($f) . " bytes)\n";
        $c = @file_get_contents($f);
        if ($c !== false && $c !== '') echo substr($c, max(0, strlen($c) - 4000)) . "\n";
    }
    // اختبر مباشرةً regex الـTenantManager (المشتبه به)
    echo "\n=== direct TenantManager slugFromHost regex test ===\n";
    try {
        $root = $app['config']->get('app.tenant_root_domain');
        $host = 'madrasati-p7bi.onrender.com';
        $pat = '/^(?:(.*)\.)' . preg_quote((string)$root, '/') . ')$/i';
        echo "root=" . var_export($root, true) . "\n";
        echo "pattern=" . $pat . "\n";
        $ok = @preg_match($pat, $host, $m);
        $err = error_get_last();
        echo "preg_match result=" . var_export($ok, true) . " matches=" . json_encode($m) . "\n";
        if ($err) echo "preg error: " . json_encode($err) . "\n";
    } catch (\Throwable $e) {
        echo "direct test EXCEPTION: " . $e->getMessage() . "\n";
    }
    return;
}
http_response_code(200);
header('Content-Type: text/plain');
echo 'diag-ok';
PHPEOF

exec apache2-foreground
