<?php
// Run daily from the scheduler, CLI only. Configure the connection as for docker/migrate.php.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../inc/lib/collective_archive.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host = getenv('DB_HOST') ?: 'db';
$user = getenv('DB_USER') ?: 'kolhoz';
$password = getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : 'kolhoz';
$database = getenv('DB_NAME') ?: 'kolhoz';
set_error_handler(static function (int $severity): never {
    throw new ErrorException('DB-06: ошибка среды', 0, $severity);
});
try {
    $db = new mysqli($host, $user, $password, $database);
    $db->set_charset('utf8mb4');
    $total = ['rating'=>0, 'cash'=>0];
    do {
        $counts = compact_collective_history($db, time());
        $total['rating'] += $counts['rating'];
        $total['cash'] += $counts['cash'];
    } while ($counts['rating'] > 0 || $counts['cash'] > 0);
    echo 'DB-06: rating=' . $total['rating'] . ', cash=' . $total['cash'] . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'DB-06: ошибка архивирования; проверьте подключение и состояние базы' . PHP_EOL);
    exit(1);
} finally {
    restore_error_handler();
}
