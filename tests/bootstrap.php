<?php
// Bootstrap HTTP-тестов (F-05). Тесты идут в контейнере tools и ходят по HTTP
// в сервис web-test, который работает на фикстурной БД kolhoz_test.
// Боевую БД kolhoz тесты не трогают: имя БД зашито ниже.

const TEST_BASE_URL = 'http://web-test';
const TEST_DB_NAME = 'kolhoz_test';

// db_connect() отдаёт приоритет окружению: тесты всегда работают только с анонимной БД.
putenv('DB_NAME=' . TEST_DB_NAME);
$_ENV['DB_NAME'] = TEST_DB_NAME;

define('TEST_DB_HOST', getenv('DB_HOST') ?: 'db');
define('TEST_DB_USER', getenv('DB_USER') ?: 'kolhoz');
define('TEST_DB_PASSWORD', getenv('DB_PASSWORD') ?: 'kolhoz');
define('TEST_BASE', rtrim(getenv('TEST_BASE_URL') ?: TEST_BASE_URL, '/'));
define('TEST_SEED', __DIR__ . '/fixtures/seed.sql');

require_once __DIR__ . '/Support/amount.php';
require_once __DIR__ . '/Http/HttpTestCase.php';
require_once __DIR__ . '/Support/QueryCounter.php';

// День бонуса выбирает сам игрок. Проверяем оба режима независимо от дня CI.
function test_bonus_day(bool $enabled, ?DateTimeImmutable $now = null): string
{
    $now ??= new DateTimeImmutable('now', new DateTimeZone(getenv('APP_TIMEZONE') ?: date_default_timezone_get()));
    return ($enabled ? $now : $now->modify('+1 day'))->format('D');
}
