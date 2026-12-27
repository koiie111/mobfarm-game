<?php
require __DIR__ . '/test_db_guard.php';
if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED') !== '1') exit(2);
require_once __DIR__ . '/../../inc/db.php';
if (!preg_match('/^kolhoz_test_numeric_[a-f0-9]{8}$/D', $argv[1] ?? '')) exit(2);
if (!db_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', $argv[1])) exit(3);
$db->select_db($argv[1]); // После проверки окружения выбираем только проверенную синтетическую схему.
function db_querll($sql, array $params = []) { return db_query($sql, $params); }
$mc = ['id'=>4, 'tehnika'=>0];
$timeArg = $argv[2] ?? '1800000000';
if (!preg_match('/^[0-9]{1,10}$/D', $timeArg)) exit(2);
$time = (int)$timeArg;
include __DIR__ . '/../../inc/count_cash.php';
echo json_encode(db_row('SELECT money,rubies,rubies_week,rating,rating_week FROM kolhoz_collective_user WHERE id=1'), JSON_THROW_ON_ERROR);
