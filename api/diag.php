<?php
// Standalone diagnostic function (bypasses Laravel) to test raw PDO pgsql to Neon.
header('Content-Type: text/plain; charset=utf-8');
echo "php=" . PHP_VERSION . "\n";
echo "pdo_pgsql=" . (extension_loaded('pdo_pgsql') ? 'yes' : 'NO') . "\n";
echo "pgsql=" . (extension_loaded('pgsql') ? 'yes' : 'no') . "\n";
echo "openssl=" . (extension_loaded('openssl') ? 'yes' : 'no') . "\n";
echo "env DB_HOST=" . (getenv('DB_HOST') ?: '(empty)') . "\n";
echo "env DB_CONNECTION=" . (getenv('DB_CONNECTION') ?: '(empty)') . "\n";

$host = getenv('DB_HOST') ?: 'ep-dry-hill-baf5v7me.c-8.eu-central-1.aws.neon.tech';
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_DATABASE') ?: 'neondb';
$user = getenv('DB_USERNAME') ?: 'neondb_owner';
$pass = getenv('DB_PASSWORD') ?: '';

foreach (['require', 'prefer', 'disable'] as $ssl) {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=$ssl;connect_timeout=8";
    $t = microtime(true);
    echo "\n--- sslmode=$ssl ---\n";
    try {
        $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
        printf("connected in %.2fs\n", microtime(true) - $t);
        echo "ver: " . $pdo->query("SELECT version()")->fetchColumn() . "\n";
        break;
    } catch (\Throwable $e) {
        printf("ERR in %.2fs: %s\n", microtime(true) - $t, substr($e->getMessage(), 0, 300));
    }
}
