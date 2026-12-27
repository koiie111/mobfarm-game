<?php 

if(empty($ku['ikonka'])){$ku['ikonka']=2;}

require_once __DIR__ . '/tick/presence.php';
tick_presence((int)$ku['id'], (int)($ku['date_last'] ?? 0), (int)$time);
tick_empty_warehouse((int)$ku['id']);

include_once 'inc/q_animals.php';

// Collective
$mcu = db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective_user` WHERE `id_user` = ?", [(int)$ku['id']]));
if ($mcu && isset($mcu['id_collective'])) {
$mc = db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective` WHERE `id` = '$mcu[id_collective]'"));
if ($mc) {
$mc['next_level'] = $mc['level'] + 1;
$mc['flowerbed_max'] = $mc['level'] * 10;
$mc['users_max'] = ($mc['level']*5) + 10 + $mc['users_add'];
$mc['users'] = db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_collective_user` WHERE `id_collective` = '$mc[id]'"),0);
} else {
    unset($mc, $mcu);
}
} else {
    unset($mc, $mcu);
}

include_once 'inc/gos_start.php';
require_once __DIR__ . '/tick/double_experience.php';
if (tick_double_experience($ku)) $dexp = 1;
// Совместимость старых форм: mdp теперь токен сессии, а не производная пароля.
$ku['mdp'] = csrf_token();

if (isset($_GET['outlogin']) && csrf_valid($_GET['outlogin'])) {
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'],
    ]);
}
session_destroy();
header('Location: /');
exit;
}

if(db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_ban` WHERE `id_user` = '$ku[id]' AND `izg` = '1' LIMIT 1"),0)!=0 && (!isset($_GET['user']) || isset($_GET['user']) && $_GET['user']!=$ku['id'])){
header("Location:?user=$ku[id]&bans");
exit;
}

$ban = db_row("SELECT * FROM `kolhoz_ban` WHERE `id_user` = ? AND `time` > ? AND `izg` = '0' ORDER BY `id` DESC LIMIT 1", [(int)$ku['id'], $time]);
if ($ban) $molchi = 1;
$us_ban = $ban ? db_fetch_array(db_querll("SELECT `id`, `pol` FROM `kolhoz_user` WHERE `id` = ?", [(int)$ban['id_who']])) : false;
?>
