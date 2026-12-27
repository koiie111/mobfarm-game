<?php
declare(strict_types=1);
require __DIR__ . '/../test_db_guard.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../../../inc/bootstrap.php';
$admin = bootstrap_web();
echo json_encode([
    'timezone' => date_default_timezone_get(),
    'offset' => date('P', 1736899200),
    'session' => session_status(),
    'user' => $GLOBALS['ku'],
    'admin' => is_array($admin),
    'cookies' => session_get_cookie_params(),
]);
