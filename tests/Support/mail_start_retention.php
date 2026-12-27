<?php
// Anonymous temporary table shadows kolhoz_mail, so the request cannot touch persistent mail.
require __DIR__ . '/test_db_guard.php';
require __DIR__ . '/../../inc/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', 'kolhoz_test');
$db->query('CREATE TEMPORARY TABLE kolhoz_mail (id INT PRIMARY KEY, time INT NULL) ENGINE=InnoDB');
$time = 1800000000;
$db->query('INSERT INTO kolhoz_mail VALUES (1,' . ($time - 8 * 86400) . '),(2,' . ($time - 400 * 86400) . '),(3,' . ($time - 86400) . ')');
$_SESSION = ['top_sys'=>100];
$ku = ['id'=>3,'ikonka'=>1];
function db_querll(string $sql) {
    global $db;
    if (str_contains($sql, 'DELETE FROM `kolhoz_mail`')) return $db->query($sql);
    throw new RuntimeException('finished mail cleanup check');
}
try { include __DIR__ . '/../../inc/start.php'; }
catch (RuntimeException $e) { if ($e->getMessage() !== 'finished mail cleanup check') throw $e; }
echo json_encode(array_column($db->query('SELECT id FROM kolhoz_mail ORDER BY id')->fetch_all(MYSQLI_ASSOC), 'id'), JSON_THROW_ON_ERROR);
