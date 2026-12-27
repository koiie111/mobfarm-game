<?php

require_once __DIR__.'/lib/error_handling.php';
require_once __DIR__.'/config.php';
require_once __DIR__.'/lib/redirect.php';

// Пустое значение сохраняет часовой пояс существующей PHP-конфигурации.
function bootstrap_timezone(): void
{
    $timezone = app_config_get('APP_TIMEZONE');
    if ($timezone === '') return;
    try {
        new DateTimeZone($timezone);
    } catch (Exception $e) {
        throw new InvalidArgumentException('Некорректный APP_TIMEZONE', 0, $e);
    }
    if (!date_default_timezone_set($timezone)) throw new InvalidArgumentException('Некорректный APP_TIMEZONE');
}

// Имена глобальных переменных здесь — существующий контракт legacy include-файлов.
function bootstrap_web(): array|false
{
    global $ku, $set, $db;
    global $sot_db_host, $sot_db_user_name, $sot_db_password, $sot_db_name, $sot_base_url;
    bootstrap_install_error_handlers();
    header_register_callback('redirect_normalize_headers');
    app_config_activate();
    bootstrap_timezone();
    session_name('SessionMid');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    require_once __DIR__ . '/lib/csrf.php';
    require_once __DIR__ . '/lib/auth.php';
    require_once __DIR__ . '/lib/login_throttle.php';
    require_once __DIR__ . '/lib/password_reset.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
    if (isset($_GET['outlogin'])) csrf_require_token($_GET['outlogin']);
    $_SESSION['execution_time'] = microtime(true);
    $_SESSION['update_page'] = ($_SESSION['update_page'] ?? 0) + 1;
    require_once __DIR__ . '/start_sess.php';
    require_once __DIR__ . '/lib/authorization.php';
    $adminka = db_fetch_assoc(db_query("SELECT * FROM `adminka` WHERE `id` = '1'"));
    require_once __DIR__ . '/lib/wallet.php';
    require_once __DIR__ . '/lib/admin_audit.php';
    require_once __DIR__ . '/lib/helicopter.php';
    require_once __DIR__ . '/functions.php';
    return $adminka;
}

// Для планировщика: подключение и функции без HTTP-сессии и текущего игрока.
function bootstrap_cli(): void
{
    global $set, $db;
    global $sot_db_host, $sot_db_user_name, $sot_db_password, $sot_db_name, $sot_base_url;
    bootstrap_install_error_handlers();
    app_config_activate();
    bootstrap_timezone();
    $bootstrap_cli = true;
    require_once __DIR__ . '/start_sess.php';
    require_once __DIR__ . '/functions.php';
}
