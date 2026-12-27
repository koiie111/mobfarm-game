<?php
// Старые страницы подключают inc/ и обращаются к изображениям от корня проекта.
chdir(dirname(__DIR__));
require_once 'inc/lib/worker_throttle.php';
$time = time();
$idm = 365;
$set['title'] = 'Удивительный Колхоз';

require_once dirname(__DIR__) . '/inc/bootstrap.php';
$adminka = bootstrap_web();
if($ku && $ku['ip']!=$_SERVER['REMOTE_ADDR']){db_querll('UPDATE `kolhoz_user` SET `ip` = ? WHERE `id` = ?', [(string)$_SERVER['REMOTE_ADDR'], $ku['id']]);}

if (isset($ku) && is_array($ku) && $adminka['teh']=='1' && !is_admin($ku))
{
http_response_code(503);
header('Retry-After: 300');
include_once"oshubka.html";
exit;
}

require_once dirname(__DIR__).'/inc/lib/layout.php';
layout_start($set['title']);

if(!$ku || $ku['id']==''){include_once 'inc/no_auth.php';}
// Гостевой обработчик завершает запрос; далее нужен действительный игрок.
if (!isset($ku) || !is_array($ku)) { http_response_code(401); exit; }

if($adminka['teh']=='1')
{
echo"<div class='content block'>Включены тех. работы!</div>";
}
include_once 'inc/start.php';

include_once 'inc/tehnika.php';

include_once 'inc/next_level.php';
$workerTick = false;
if (worker_tick_has_work($ku)) {
    $workerInterval = worker_tick_interval(app_config_get('WORKER_TICK_INTERVAL'));
    $workerTick = worker_tick_claim((int)$ku['id'], null, $workerInterval);
}
if ($workerTick) include_once 'inc/sadovnik.php';
include_once 'inc/uhead.php';
if ($workerTick) include_once 'inc/trofimm.php';
if ($workerTick) include_once 'inc/workmans.php';
unset($workerTick, $workerInterval);

//======================
require_once dirname(__DIR__) . '/inc/routes.php';
include_once dirname(__DIR__) . '/inc/dispatch.php';
layout_end();
?>
