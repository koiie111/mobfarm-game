<?php
// Просмотр склада и выпуск токенов требуют действительного игрока.
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog.php';
?><title>Рынок</title>
<?php 
?>
<div class="event"><h1>Рынок</h1></div>
<?php
echo "<div class='content'>";
echo "<div class='content block'>";
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/market_sale.php';
if (isset($_GET['sell']) && isset($_GET['sell_all'])) { csrf_check(); http_response_code(400); exit; }
if (isset($_GET['sell_all']) || (isset($_GET['sell']) && (int)$_GET['sell']>0)) {
    csrf_check();
    $uid=(int)$ku['id']; $token=$_GET['once'] ?? null;
    $item=isset($_GET['sell_all']) ? null : (int)$_GET['sell'];
    try {
        market_sale($uid,$item,$time,$token,isset($mc) ? (int)$mc['id'] : null);
    } catch (DomainException $e) {
        err_game($e->getMessage()); include_once 'inc/foot.php'; exit;
    }
    if (http_response_code()===409) exit;
    header('Location:?market&'.passgen()); exit;
}
$marketSaleToken=action_token_issue((int)$ku['id'], 'market_sale');
$marketDisplayRecipes=catalog_display_rows('plant2');
echo "<div><h3>Домашние заготовки</h3>";
echo "<ul class='ptm'>";
$q=db_querll("SELECT * FROM `kolhoz_market` WHERE `id_user` = '$ku[id]' AND `arena` = '0'");
if(db_num_rows($q)==0)echo "<li>Для продажи ничего нет</li>";
$cm='0';
while($post=db_fetch_array($q))
{
$plant2=$marketDisplayRecipes[(int)$post['id_plant2']] ?? false;
if (!$plant2 || (float)$plant2['count'] <= 0) {
echo "<li>Неизвестный товар (<span>".hsc((string)($post['count'] ?? ''))."</span>)</li>";
continue;
}
$d=1;
if($ku['double_res']>time()){
$d=2;
}

$m=sale_floor_ratio((string)$plant2['rubies'],(string)$post['count'],(string)$plant2['count'],$d);
echo "<li><div><img width='16' height='16' src='images/icons/recipes.png' alt='o'><span class='title'>".hsc($plant2['name'])."</span> (<span>$post[count]</span>): <a href='?market&tachka=$post[id]'></a> принесет прибыль</a> : <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>$m</span>
</div></li>";
$d=1;
if($ku['double_res']>time()){
$d=2;
}
$cm=sale_integer_multiply(sale_integer_add($cm,$m),(string)$d);
}
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_market` WHERE `id_user` = '$ku[id]'"),0)!=0)echo "<li><img alt='*' width='16' height='16' src='images/icons/ruby.png'> <a href='?market&sell_all".csrf_q()."&once=$marketSaleToken'>Продать оптом</a> за <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>$cm</span></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
?>
