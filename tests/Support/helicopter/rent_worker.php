<?php
// Работает только с отдельной анонимной базой тестов.
if (PHP_SAPI !== 'cli' || getenv('DB_NAME') !== 'kolhoz_test' || getenv('HELICOPTER_RACE_TEST') !== '1') exit(2);
define('TEST_DB_NAME', 'kolhoz_test');
require __DIR__ . '/../../../inc/db.php';
require __DIR__ . '/../../../inc/lib/helicopter_rent.php';
if (!db_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', 'kolhoz_test')) exit(3);
$marker = $argv[1] ?? '';
$release = $argv[2] ?? '';
$claim = $marker === '-' ? null : static function () use ($marker, $release): bool {
    file_put_contents($marker, 'locked');
    $until = microtime(true) + 10;
    while (!is_file($release) && microtime(true) < $until) usleep(10000);
    return is_file($release);
};
echo helicopter_rent(3, 1, 1, (int)$argv[3], $claim) ? '1' : '0';
