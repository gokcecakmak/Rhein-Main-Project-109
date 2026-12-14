<?php
/**
 * Test başlangıcı:
 *  1. Test veritabanını tests/schema.sql ile sıfırdan kurar.
 *  2. PHP'nin yerleşik sunucusunu test veritabanına bağlı olarak başlatır.
 *  3. Testler bitince sunucuyu kapatır.
 */

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}
require __DIR__ . '/Http/HttpTestCase.php';

// CLI'da session_start() header göndermeye çalışmasın (Unit testleri için).
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.cache_limiter', '');

$dbHost = getenv('TEST_DB_HOST');
$dbName = getenv('TEST_DB_NAME');
$dbUser = getenv('TEST_DB_USER');
$dbPass = getenv('TEST_DB_PASS');
$port   = (int) getenv('TEST_SERVER_PORT');

// 1. Şemayı kur
$pdo = new PDO(
    "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

// 2. Sunucuyu başlat (src/ = document root, sitedeki gibi /admin/login.php)
$env = array_merge(getenv(), [
    'DB_HOST' => $dbHost,
    'DB_NAME' => $dbName,
    'DB_USER' => $dbUser,
    'DB_PASS' => $dbPass,
]);
$docRoot = realpath(__DIR__ . '/../src');
$server = proc_open(
    ['php', '-d', 'display_errors=0', '-d', 'log_errors=1', '-S', "127.0.0.1:$port", '-t', $docRoot],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/php-test-server.log', 'w']],
    $pipes,
    $docRoot,
    $env
);

// Sunucu hazır olana kadar bekle
$ready = false;
for ($i = 0; $i < 50; $i++) {
    $conn = @fsockopen('127.0.0.1', $port);
    if ($conn) {
        fclose($conn);
        $ready = true;
        break;
    }
    usleep(100_000);
}
if (!$ready) {
    fwrite(STDERR, "Test sunucusu başlatılamadı (port $port).\n");
    exit(1);
}

define('TEST_BASE_URI', "http://127.0.0.1:$port");

// 3. Testler bitince sunucuyu kapat
register_shutdown_function(static function () use ($server) {
    proc_terminate($server);
    proc_close($server);
});
