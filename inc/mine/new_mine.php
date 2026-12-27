<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once __DIR__ . '/../lib/action_token.php';
if(isset($_GET['new_mine']) && (isset($_GET['ok']) || db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]'"),0)<50))
{
if(isset($_GET['ok']))
{
$minePurchaseUid=(int)$ku['id'];
$minePurchasePrice=0;
$minePurchaseToken=$_GET['once'] ?? null;
$minePurchaseResult=db_tx(function () use ($minePurchaseUid, $minePurchaseToken, &$minePurchasePrice) {
$minePurchaseUser=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$minePurchaseUid]);
if (!$minePurchaseUser || !action_token_consume_tx($minePurchaseUid, 'mine_purchase', $minePurchaseToken)) return false;
if ((int)$minePurchaseUser['level'] < 9) return false;
$minePurchaseCount=(int)db_val('SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = ?', [$minePurchaseUid]);
if ($minePurchaseCount>=50) return 'limit';
$minePurchasePrice=cpg($minePurchaseCount);
if ($minePurchasePrice > 0 && !wallet_spend($minePurchaseUid, 'rubies', $minePurchasePrice)) return false;
if (db_exec('INSERT INTO `kolhoz_mine` SET `id_user` = ?', [$minePurchaseUid]) !== 1) throw new \RuntimeException('Не удалось создать шахту');
return true;
});
if (http_response_code() === 409) exit;
if($minePurchaseResult === false) {
wallet_refresh($ku);
$_SESSION['no_rubies']=max(0, $minePurchasePrice-$ku['rubies']);
}
header("Location:?mymine&".passgen());
exit;
}
else
{
$minePurchasePageToken=action_token_issue((int)$ku['id'], 'mine_purchase');
echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="blockings"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?mymine&new_mine&ok&once='.$minePurchasePageToken.csrf_q().'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?mymine"><span>
Нет, отказываюсь</span></a></li></ul>';
include_once 'inc/foot.php';
}
}
?>