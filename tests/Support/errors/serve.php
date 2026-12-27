<?php
require_once __DIR__.'/../../../inc/bootstrap.php';
bootstrap_install_error_handlers();
if (getenv('TEST_LOCAL_CONFIG') !== false) app_config_activate((string)getenv('TEST_LOCAL_CONFIG'));
$GLOBALS['ku']=['id'=>42];
if (($_GET['case'] ?? '') === 'fatal') {
    // Передаём ошибку установленному обработчику без устаревшего вызова trigger_error.
    $handler = set_error_handler(static fn(): bool => false);
    restore_error_handler();
    $handler(E_USER_ERROR, 'FATAL_SECRET', __FILE__, __LINE__);
}
trigger_error('WARNING_SECRET_TOKEN SQL SELECT PRIVATE', E_USER_WARNING);
echo 'PRIVATE_BUFFER_SECRET';
throw new RuntimeException('PASSWORD_SECRET SQL SELECT PRIVATE');
