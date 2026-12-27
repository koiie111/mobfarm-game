<?php
require __DIR__.'/../test_db_guard.php';
require __DIR__.'/../../../inc/bootstrap.php';
$config=app_config_activate($argv[1]);
bootstrap_timezone();
echo json_encode([
    'timezone'=>date_default_timezone_get(), 'session'=>session_status(),
    'db_host'=>$GLOBALS['sot_db_host'] ?? null, 'db_user'=>$GLOBALS['sot_db_user_name'] ?? null,
    'base_url'=>$GLOBALS['sot_base_url'] ?? null, 'debug'=>app_config_get('APP_DEBUG'),
    'gift_limit'=>GIFT_RATE_LIMIT, 'gift_window'=>GIFT_RATE_WINDOW_SECONDS,
],JSON_THROW_ON_ERROR);
