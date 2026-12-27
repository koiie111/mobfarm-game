<?php
require __DIR__ . '/test_db_guard.php';
if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED') !== '1') exit(2);
require_once __DIR__ . '/../../inc/lib/collective_archive.php';
if (!preg_match('/^kolhoz_test_numeric_[a-f0-9]{8}$/D', $argv[1] ?? '')) exit(2);
$db = new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', $argv[1]);
try { echo json_encode(compact_collective_history($db, 1800000000), JSON_THROW_ON_ERROR); }
catch (Throwable $e) { fwrite(STDERR, $e->getMessage()); exit(1); }
