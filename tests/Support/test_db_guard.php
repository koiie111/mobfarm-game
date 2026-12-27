<?php
// Подпроцессы не наследуют bootstrap PHPUnit, поэтому проверяют имя БД до подключения.
if (getenv('DB_NAME') !== 'kolhoz_test') {
    throw new RuntimeException('Тестовый процесс должен использовать только kolhoz_test');
}
if (!defined('TEST_DB_NAME')) define('TEST_DB_NAME', 'kolhoz_test');
