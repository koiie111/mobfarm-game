<?php

if (isset($_GET['mymine'],$_GET['bomb_all']))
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
$orat=0;
$token=$_GET['once'] ?? null;
$expectedSkill=(int)($GLOBALS['ku']['bomber'] ?? 0);
$bombed=db_tx(function () use ($uid, $time, $rat, $token, $expectedSkill, &$orat) {
$player=db_row('SELECT `level`, `bomber` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$player || !action_token_consume_tx($uid, 'mine_bomb_all', $token)) return false;
if ((int)$player['level'] < 9 || $expectedSkill <= 0 || (int)$player['bomber'] !== $expectedSkill) return false;
$count=db_exec('UPDATE `kolhoz_mine` SET `bomb` = 1 WHERE `id_user` = ? AND `id_plant2` = 0 AND `time` <= ? AND `bomb` = 0', [$uid, $time]);
if ($count < 0) throw new \RuntimeException('Не удалось взорвать шахты');
if ($count === 0) return false;
// Прежний массовый расход энергии применяется один раз за действие.
if (db_exec('UPDATE `kolhoz_user` SET `energi` = `energi` - ? WHERE `id` = ?', ['0.20', $uid]) < 0) throw new \RuntimeException('Не удалось записать расход энергии');
$orat=$rat*$count;
if ($orat != 0) wallet_adjust($uid, 'rating', $orat);
update_mc($orat);
return true;
});
if (http_response_code() === 409) exit;
if ($bombed) $_SESSION['rating']=$orat;

header("Location:?mymine&".passgen());

exit;

}

?>