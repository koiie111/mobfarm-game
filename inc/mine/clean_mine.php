<?php
if(isset($_GET['clean_mine']) && isset($_GET['ok']))
{
$uid=(int)$ku['id'];
$cena=0;
$token=$_GET['once'] ?? null;
$cleaned=db_tx(function () use ($uid, $time, $token, &$cena) {
$user=db_row('SELECT `level`, `time_cp2`, `count_cp2` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if ($user === null || (int)$user['level'] < 9) return false;
if (!action_token_consume_tx($uid, 'mine_clean_'.(int)$user['count_cp2'], $token)) return false;
$cena=(int)$user['time_cp2']>$time ? (int)$user['count_cp2']*10 : 0;
if ($cena > 0 && !wallet_spend($uid, 'rubies', $cena)) return false;
if (db_exec('UPDATE `kolhoz_mine` SET `id_plant2` = 0, `cultivator2` = 0, `time` = ? WHERE `id_user` = ?', [$time, $uid]) < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось очистить шахты');
if (db_exec('UPDATE `kolhoz_user` SET `count_cp2` = `count_cp2` + 1, `time_cp2` = ? WHERE `id` = ?', [$time+86400, $uid]) !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось сохранить очистку шахт');
return true;
});
if (http_response_code() === 409) exit;
if (!$cleaned) {
wallet_refresh($ku);
$_SESSION['no_rubies']=max(0, $cena-$ku['rubies']);
header("Location:?mymine");
exit;
}
$_SESSION['cp']=1;
header("Location:?mymine");
exit;
}
elseif(isset($_GET['clean_mine']))
{
$cleanToken=action_token_issue((int)($GLOBALS['ku']['id'] ?? 0), 'mine_clean_'.(int)($GLOBALS['ku']['count_cp2'] ?? 0));
echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="blockings"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?mymine&clean_mine&ok'.csrf_q().'&once='.$cleanToken.'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?mymine"><span>Нет, отказываюсь</span></a></li></ul>';
include_once 'inc/foot.php';
}
?>