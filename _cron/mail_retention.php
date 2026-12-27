<?php
// Очистка только из CLI, доступного системному планировщику; HTTP-вызовы запрещены.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Доступ запрещён'); }
require_once __DIR__ . '/../inc/lib/mail_retention.php';
require_once __DIR__ . '/../inc/config.php';
$config = app_config_load();
$host = $config['DB_HOST'];
$user = $config['DB_USER'];
$password = $config['DB_PASSWORD'];
$name = $config['DB_NAME'];
if ($host === null || $host === '' || $user === null || $user === '' || $password === null || $name === null || $name === '') {
    fwrite(STDERR, "Укажите DB_HOST, DB_USER, DB_PASSWORD и DB_NAME для очистки почты.\n");
    exit(1);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli($host, $user, $password, $name);
    $count = mail_purge_expired($db, time(), $config['MAIL_RETENTION_DAYS']);
    echo "Удалено писем старше {$config['MAIL_RETENTION_DAYS']} суток: $count\n";
    $db->close();
} catch (Throwable $e) {
    fwrite(STDERR, "Не удалось выполнить очистку почты.\n");
    exit(1);
}
