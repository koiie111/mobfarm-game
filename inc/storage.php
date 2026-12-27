
<?php 
// Просмотр склада и выпуск токенов требуют действительного игрока.
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
?>
<div class="event"><h1>Склад</h1></div>
<?php
echo "<div class='content'>";
echo "<div class='blockings'>";
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/mining_sale.php';
if (isset($_GET['sell']) && isset($_GET['sell_all'])) { csrf_check(); http_response_code(400); exit; }
if (isset($_GET['sell_all']) || (isset($_GET['sell']) && (int)$_GET['sell']>0)) {
    csrf_check();
    $uid=(int)$ku['id']; $token=$_GET['once'] ?? null;
    $item=isset($_GET['sell_all']) ? null : (int)$_GET['sell'];
    try {
        mining_sale($uid,$item,$time,$token,isset($mc) ? (int)$mc['id'] : null,'storage');
    } catch (DomainException $e) {
        err_game($e->getMessage()); include_once 'inc/foot.php'; exit;
    }
    if (http_response_code()===409) exit;
    header('Location:?storage&'.passgen()); exit;
}
$storageSaleToken=action_token_issue((int)$ku['id'], 'mining_sale_storage');
echo "<div><h3>Добыто..</h3>";
echo "<ul class='ptm'>";
$q=db_query("SELECT * FROM `kolhoz_storage` WHERE `id_user` = '$ku[id]' AND `arena` = '0'");
if(db_num_rows($q)==0)echo "<li>Для продажи ничего нет</li>";
$cm='0';
while($post=db_fetch_array($q))
{
$plant2=db_fetch_array(db_query("SELECT * FROM `kolhoz_quarry` WHERE `id` = '$post[id_plant2]'"));
if (!$plant2 || (float)$plant2['count'] <= 0) {
echo "<li>Неизвестный товар (<span>".hsc((string)($post['count'] ?? ''))."</span>)</li>";
continue;
}
$m=sale_floor_ratio((string)$plant2['money'],(string)$post['count'],(string)$plant2['count']);
echo "<li><div><img width='16' height='16' src='images/icons/mine.png' alt='o'><span class='title'>".hsc($plant2['name'])."</span> (<span>$post[count]</span>): <a href='?storage&tachka=$post[id]'></a> принесет прибыль</a> : <img width='16' height='16' src='images/icons/moneyplus.png' alt='o'><span>$m</span>
</div></li>";
$cm=sale_integer_add($cm,$m);
}
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_storage` WHERE `id_user` = '$ku[id]'"),0)!=0)echo "<li><img alt='*' width='16' height='16' src='images/icons/moneyplus.png'> <a href='?storage&sell_all".csrf_q()."&once=$storageSaleToken'>Продать оптом</a> за <img width='16' height='16' src='images/icons/moneyplus.png' alt='o'><span>$cm</span></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
?>