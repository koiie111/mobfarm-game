<?php
declare(strict_types=1);
require __DIR__ . '/../test_db_guard.php';
require __DIR__ . '/../../../inc/bootstrap.php';
bootstrap_cli();
echo json_encode([
    'timezone' => date_default_timezone_get(),
    'offset' => date('P', 1736899200),
    'session' => session_status(),
    'session_data' => array_key_exists('_SESSION', $GLOBALS),
    'user' => array_key_exists('ku', $GLOBALS),
    'db' => (bool)db_val('SELECT DATABASE() = ?', ['kolhoz_test']),
]);
