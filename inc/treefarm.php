<?php 
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog.php';
require_once __DIR__ . '/lib/income_preview.php';
require_once __DIR__ . '/lib/tree_income.php';
require_once __DIR__ . '/lib/animal_sale.php';
if($ku['level']<20){
echo "<div class='content'>";
echo "<div class='content block'>";
echo"Доступ с 20 уровня";
include_once 'inc/foot.php';
exit;
}

// Несколько независимых действий не выполняются до инициализации сада.
$treeFarmActionKeys=['new_petground','level','level_all','sell','buy','food','ydob_all','money','money_all','sell_all_t','buy_tree_all'];
$treeFarmActionCount=count(array_intersect($treeFarmActionKeys,array_keys($_GET)));
if (isset($_GET['mytreefarm']) && in_array($_GET['mytreefarm'],['sv','rv'],true)) $treeFarmActionCount++;
if ($treeFarmActionCount>1) { csrf_check(); http_response_code(400); return; }
unset($treeFarmActionKeys,$treeFarmActionCount);
// Явные действия проверяются до автоматического создания начальных участков.
if (isset($_GET['level']) || isset($_GET['level_all']) || isset($_GET['ydob_all']) ||
    isset($_GET['money']) || isset($_GET['money_all']) ||
    isset($_GET['food'], $_GET['select']) ||
    (isset($_GET['ok']) && (isset($_GET['sell']) || isset($_GET['sell_all_t']) ||
        isset($_GET['buy']) || isset($_GET['buy_tree_all']))) ||
    (isset($_GET['mytreefarm']) && in_array($_GET['mytreefarm'], ['sv', 'rv'], true))) {
    csrf_check();
}
require_once 'inc/lib/treeground_purchase.php';
if (isset($_GET['new_petground'],$_GET['ok'])) {
    csrf_check();
    include_once 'inc/new_treeground.php';
    return;
}
// Кормление проверяет claim до автоматического добора мест.
if (isset($_GET['ydob_all']) || (isset($_GET['food']) && (isset($_GET['select']) || isset($_GET['once'])))) {
    if (isset($_GET['ydob_all'])) include 'inc/ydob_all.php';
    else include 'inc/ydob.php';
    return;
}
// Покупка проверяет claim до автоматического добора мест.
if (isset($_GET['ok']) && (isset($_GET['buy']) || isset($_GET['buy_tree_all']))) {
    if (isset($_GET['buy'])) include 'inc/buy_tree.php';
    else include 'inc/buy_tree_all.php';
    return;
}
// Подтверждение продажи проверяет claim до добора мест.
if (isset($_GET['ok']) && (isset($_GET['sell']) || isset($_GET['sell_all_t']))) {
    if (isset($_GET['sell'])) include 'inc/sell_tree.php';
    else include 'inc/sell_tree_all.php';
    return;
}
// Улучшение проверяет claim до автоматического добора мест.
if (isset($_GET['level']) || isset($_GET['level_all'])) {
    if (isset($_GET['level'])) include 'inc/t_level.php';
    else include 'inc/t_level_all.php';
    return;
}
// Сбор дохода проверяет claim до автоматического добора мест.
if (isset($_GET['money']) || isset($_GET['money_all'])) {
    if (isset($_GET['money'])) include 'inc/t_money.php';
    else include 'inc/t_money_all.php';
    return;
}
treeground_initialize((int)$ku['id']);

if(isset($_GET['mytreefarm']) && $_GET['mytreefarm']=='sv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?mytreefarm"); exit;
}
if(isset($_GET['mytreefarm']) && $_GET['mytreefarm']=='rv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '0' WHERE `id` = '$ku[id]'");
header("Location:?mytreefarm"); exit;
}
include_once 'inc/new_treeground.php';
include_once 'inc/t_level.php';
include_once 'inc/t_level_all.php';
include_once 'inc/sell_tree.php';
include_once 'inc/buy_tree.php';
if (isset($_GET['sell_all_t'])) { include_once 'inc/sell_tree_all.php'; }
if (isset($_GET['buy_tree_all'])) { include_once 'inc/buy_tree_all.php'; }
include_once 'inc/ydob.php';
include_once 'inc/ydob_all.php';
include_once 'inc/t_money.php';
include_once 'inc/t_money_all.php';
include_once 'inc/t_animals.php';
if(isset($_SESSION['err']))
{
echo err_game("Не хватает овощей в амбаре");
unset($_SESSION['err']);
}
echo "<div class='event'><h1>Сад</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ku['time_shmel']-$time)."</span></span></li>";
if($ku['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ku['time_yastreb']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";

$treeDisplayPlaces = db_all('SELECT id, id_pet, level, time, time_money2 FROM kolhoz_treeground WHERE id_user = ?', [(int)$ku['id']]);
if($ku['fooder2']>0)
{
$count_gol=0;
foreach ($treeDisplayPlaces as $post)
{
if (empty($post['id_pet'])) continue;
$max_time=$time+$post['level']*(3600*4);
$mezh_time=$max_time-$post['time'];
if($mezh_time>=4*3600)$count_gol++;
}
if($count_gol!=0)echo "<img width='16' height='16' src='images/udobritel.png' alt='o'> <a href='?mytreefarm&ydob_all".csrf_q()."&once=".action_token_issue((int)$ku['id'], 'tree_food_all')."'>Удобрить все деревья</a>";
}

$treeUpgradeOneToken=action_token_issue((int)$ku['id'],'tree_upgrade_one');
$treeUpgradeAllToken=action_token_issue((int)$ku['id'],'tree_upgrade_all');
$treeIncomeSingleToken=action_token_issue((int)$ku['id'],'tree_income_single');
$treeIncomeAllToken=action_token_issue((int)$ku['id'],'tree_income_all');
$treefarmDisplayCatalog=catalog_display_rows('tree');
if($ku['conveyor2']>0 && !isset($_GET['moderate']))
{
$money2=0;
foreach ($treeDisplayPlaces as $post)
{
if (empty($post['id_pet'])) continue;
$pet=$treefarmDisplayCatalog[(int)$post['id_pet']] ?? false;
if (!$pet) continue;
$d_money=intdiv((int)$post['time_money2'],14400);
if($d_money>0)
{
$nt=$post['time_money2']-($d_money*14400);
$count=1;
$count_conveyor_act2=0;
if(isset($conveyor_act2))$count_conveyor_act2=($count/100)*$conveyor_act2;
$count=$count_conveyor_act2+$count;

$money=tree_income_multiplier($count, (int)($ku['vetriak_time'] ?? 0), (int)$time)*$pet['money']*$d_money;
$money2=$money2+$money;
}
}
if($money2>0)echo "<div><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?mytreefarm&money_all".csrf_q()."&once=$treeIncomeAllToken'>Собрать у всех урожай</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>".income_preview_format($money2)."</span></span></div>";
}
if($ku['sv']==0)echo "<img width='16' height='16' src='images/icons/down.png' alt='o'> <a href='?mytreefarm=sv".csrf_q()."'>Свернуть</a><br>";
if($ku['sv']==1)echo "<img width='16' height='16' src='images/icons/up.png' alt='o'> <a href='?mytreefarm=rv".csrf_q()."'>Развернуть</a><br>";
echo "<div class='ptm'><ul>";
foreach ($ku['sv']==1 ? array_slice($treeDisplayPlaces,0,1) : $treeDisplayPlaces as $post)
{
$pet=$treefarmDisplayCatalog[(int)$post['id_pet']] ?? false;
if ($post['id_pet'] != 0 && !$pet) {
    echo "<li><img width='48' height='48' src='images/dirt_new.jpg' alt='o' class='portrait'><div><span class='title'>Неизвестное дерево</span></div><div style='clear:both'></div></li>";
    continue;
}

echo "<li><img width='48' height='48' src='".($post['id_pet']==0?"images/dirt_new.jpg":"images/trees/$pet[id].png")."' alt='o' class='portrait'>";
echo "<div>";
if($post['id_pet']==0)
{
echo "<img alt='o' width='16' height='16' src='images/icons/tree.png'> <a href='?mytreefarm&buy=$post[id]'>Купить дерево</a>";
}
else
{
if(!isset($_GET['moderate']))
{

echo "<span class='title'>".hsc($pet['name'])."</span>";
if($post['time']>$time)echo "<span class='small minor'> (Удобрения на ".time_left($post['time']-$time).")</span><br/>";
}
if(isset($_GET['moderate']))
{
$salePrice=animal_sale_preview((string)$pet['cena']);
if ($salePrice !== null) echo "<li><img alt='' width='16' height='16' src='images/icons/money.png'> <a href='?mytreefarm&sell=$post[id]'>Продать дерево</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>".$salePrice."</span></span></li>";
else echo '<li>Продажа сейчас недоступна</li>';
if($post['level']<20)
{
$post['next_level']=$post['level']+1;
$money_all_levels=0;
for($kp=$post['next_level'];$kp<=20;$kp++)
{
$money_all_levels=$money_all_levels+$kp;
}
echo "<li><img alt='' width='16' height='16' src='images/icons/up.png'> <a href='?mytreefarm&level=$post[id]".csrf_q()."&once=$treeUpgradeOneToken'>Улучшить место</a> за <span><img
width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$post[next_level] тыс.</span></span>
<span class='small minor'>(с $post[level] до $post[next_level])</span></li>
<li><img alt='' width='16' height='16' src='images/icons/up.png'> <a href='?mytreefarm&level_all=$post[id]".csrf_q()."&once=$treeUpgradeAllToken'>Улучшить место</a> за <span><img
width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$money_all_levels тыс.</span></span>
<span class='small minor'>(с $post[level] до 20)</span></li>";
}
}
else
{
$d_money=intdiv((int)$post['time_money2'],14400);
if($d_money>0)
{
$nt=$post['time_money2']-($d_money*14400);
$count=1;
$count_conveyor_act2=0;
if(isset($conveyor_act2))$count_conveyor_act2=($count/100)*$conveyor_act2;
$count=$count_conveyor_act2+$count;

$money=tree_income_multiplier($count, (int)($ku['vetriak_time'] ?? 0), (int)$time)*$pet['money']*$d_money;
echo " <img width='16' height='16' src='images/icons/money.png' alt='o'> <a class='' href='?mytreefarm&money=$post[id]".csrf_q()."&once=$treeIncomeSingleToken'>Собрать урожай</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>".income_preview_format($money)."</span></span>";
}
else
{
$max_time=$time+$post['level']*(3600*4);
$mezh_time=$max_time-$post['time'];
if($mezh_time>=4*3600)echo " <img width='16' height='16' src='images/udobritel.png' alt='o'> <a class='' href='?mytreefarm&food=$post[id]'><span>Удобрить</span></a>";
}
}
}
echo "</div>";
echo "<div style='clear:both'></div></li>";
}
if(count($treeDisplayPlaces)<40)echo "<li><img width='48' height='48' src='images/dirt_new.jpg' alt='o' class='portrait'><div><span class='title'>Новое место</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?mytreefarm&new_petground'>Купить</a> за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".cpg(count($treeDisplayPlaces))."</span> рубинов</span></div><div style='clear:both'></div></li>";
echo "</ul>";
if (array_filter($treeDisplayPlaces, static fn(array $place): bool => (string)$place['id_pet'] === '0')) echo "<div><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?mytreefarm&buy_tree_all'>Купить сад</a>";
if(isset($_GET['moderate']))
{
$saleInfo=db_fetch_array(db_querll('SELECT COUNT(*) AS n, CASE WHEN COALESCE(SUM(p.cena),0) >= 9007199254740992 THEN 0 ELSE 1 END AS available, CAST(GREATEST(TRUNCATE(COALESCE(SUM(p.cena),0)/2,0),0) AS CHAR) AS payout FROM kolhoz_treeground g JOIN kolhoz_tree p ON p.id=g.id_pet WHERE g.id_user=?', [(int)$ku['id']]));
if($saleInfo && $saleInfo['n'] > 0 && $saleInfo['available'])
echo "<li><img alt='' width='16' height='16' src='images/icons/money.png'> <a href='?mytreefarm&sell_all_t'>Вырубать все деревья</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>".$saleInfo['payout']."</span></span></li>";
elseif($saleInfo && $saleInfo['n'] > 0) echo "<li>Продажа всех сейчас недоступна</li>";
}
echo "<div class='ptm'><img width='16' height='16' src='images/icons/refresh.png' alt='o'> <a href='?mytreefarm&reflesh=".random_int(99999,99999999)."'>Обновить</a><img alt='o' width='16' height='16' src='images/icons/moderate.png'> <a href='?mytreefarm&moderate'>Управление</a></div></div>";
include_once 'inc/foot.php';
?>