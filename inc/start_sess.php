<?php 
require_once __DIR__.'/config.php';
if (app_config_current() === null) app_config_activate();
include_once dirname(__FILE__).'/db.php';

// DB_* допускаются вместо локального конфига, но пустую конфигурацию не используем.
if ((!getenv('DB_HOST') && empty($sot_db_host))
    || (!getenv('DB_USER') && empty($sot_db_user_name))
    || (getenv('DB_PASSWORD') === false && !isset($sot_db_password))
    || (!getenv('DB_NAME') && empty($sot_db_name))) {
    error_log('Не задана конфигурация базы данных.');
    http_response_code(500);
    exit('Ошибка конфигурации базы данных.');
}
if(!db_connect($sot_db_host ?? null, $sot_db_user_name ?? null, $sot_db_password ?? null, $sot_db_name ?? null)){
header("Location:/404.html");
exit;
}

require_once __DIR__.'/lib/sql_stats.php';

function db_querll($sql, array $params = []){
    return db_query($sql, $params);
}

if (empty($bootstrap_cli)) {
// `search_accelerator`="'.$_SESSION['search_accelerator'].'" and 
$ku = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_user` WHERE `id` = ?', [(int)($_SESSION['id_user'] ?? 0)]));
if(!$ku || $ku['id']==''){$ku = null;}
}

$set['p_str']=10;
?>
