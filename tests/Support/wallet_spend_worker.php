<?php
// Рабочий процесс теста параллельных списаний (ECO-01): ждёт общего момента старта и списывает.
// Аргументы: uid cur amount старт(микросекунды). Печатает 1 или 0.
require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/wallet.php';
[, $uid, $cur, $amount, $start] = $argv;
putenv('DB_NAME=kolhoz_test');
db_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', 'kolhoz_test');
while (microtime(true) < (float)$start) {
    usleep(200);
}
echo wallet_spend((int)$uid, $cur, (int)$amount) ? '1' : '0';
