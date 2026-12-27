<?php
if (!isset($time)) return;
if(isset($_GET['mymine'], $_GET['bomb']) && (int)$_GET['bomb']>0)
{
require_once 'inc/lib/experience.php';
$rat=experience_compose((float)1, [
    isset($sc_act) ? 100 : 0,
    isset($vtr_act) ? 300 : 0,
    isset($drakon_act) ? 300 : 0,
    (float)($bomber_act ?? 0) * (isset($shmel_act) ? 2 : 1),
    isset($school_act) ? 100 : 0,
    isset($lib_act) ? 50 : 0,
], isset($dexp));
if(isset($dexp5))$rat=$rat*5;

$uid=(int)$ku['id'];
$mineId=(int)$_GET['bomb'];
$token=$_GET['once'] ?? null;
$bombed=db_tx(function () use ($uid, $mineId, $time, $rat, $token) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? AND `level` >= 9 FOR UPDATE', [$uid]) === null) return false;
if (!action_token_consume_tx($uid, 'mine_bomb_single', $token)) return false;
$changed=db_exec('UPDATE `kolhoz_mine` SET `bomb` = 1 WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = 0 AND `time` <= ? AND `bomb` = 0', [$mineId, $uid, $time]);
if ($changed < 0) throw new \RuntimeException('Не удалось взорвать шахту');
if ($changed !== 1) return false;
if ($rat != 0) wallet_adjust($uid, 'rating', $rat);
update_mc($rat);
return true;
});
if (http_response_code() === 409) exit;
if ($bombed) $_SESSION['rating']=$rat;
header("Location:?mymine&".passgen());
exit;
}
?>