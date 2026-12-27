<?php
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog.php';
require_once __DIR__ . '/lib/income_preview.php';
require_once __DIR__ . '/lib/animal_sale.php';
if($ku['level']<10){
echo "<div class='content'>";
echo "<div class='content block'>";
echo"Доступ с 10 уровня";
include_once 'inc/foot.php';
exit;
}

// Несколько независимых действий не выполняются до инициализации загонов.
$petFarmActionKeys=['new_petground','level','level_all','sell','buy','food','food_all','money','money_all','sell_all','buy_all'];
$petFarmActionCount=count(array_intersect($petFarmActionKeys,array_keys($_GET)));
if (isset($_GET['mypetfarm']) && in_array($_GET['mypetfarm'],['sv','rv'],true)) $petFarmActionCount++;
if ($petFarmActionCount>1) { csrf_check(); http_response_code(400); return; }
unset($petFarmActionKeys,$petFarmActionCount);
// Явные действия проверяются до автоматического создания начальных загонов.
if (isset($_GET['level']) || isset($_GET['level_all']) || isset($_GET['food_all']) ||
    isset($_GET['money']) || isset($_GET['money_all']) ||
    (isset($_GET['food'], $_GET['select'])) ||
    (isset($_GET['ok']) && (isset($_GET['sell']) || isset($_GET['sell_all']) ||
        isset($_GET['buy']) || isset($_GET['buy_all']))) ||
    (isset($_GET['mypetfarm']) && in_array($_GET['mypetfarm'], ['sv', 'rv'], true))) {
    csrf_check();
}
require_once 'inc/lib/petground_purchase.php';
if (isset($_GET['new_petground'],$_GET['ok'])) {
    csrf_check();
    include_once 'inc/new_petground.php';
    return;
}
// Кормление проверяет claim до автоматического добора мест.
if (isset($_GET['food_all']) || (isset($_GET['food']) && (isset($_GET['select']) || isset($_GET['once'])))) {
    if (isset($_GET['food_all'])) include 'inc/food_all.php';
    else include 'inc/food.php';
    return;
}
// Покупка проверяет claim до автоматического добора мест.
if (isset($_GET['ok']) && (isset($_GET['buy']) || isset($_GET['buy_all']))) {
    if (isset($_GET['buy'])) include 'inc/buy_animal.php';
    else include 'inc/buy_animal_all.php';
    return;
}
// Подтверждение продажи проверяет claim до добора мест.
if (isset($_GET['ok']) && (isset($_GET['sell']) || isset($_GET['sell_all']))) {
    if (isset($_GET['sell'])) include 'inc/sell_animal.php';
    else include 'inc/sell_animal_all.php';
    return;
}
// Улучшение проверяет claim до автоматического добора мест.
if (isset($_GET['level']) || isset($_GET['level_all'])) {
    if (isset($_GET['level'])) include 'inc/level.php';
    else include 'inc/level_all.php';
    return;
}
// Сбор дохода проверяет claim до автоматического добора мест.
if (isset($_GET['money']) || isset($_GET['money_all'])) {
    if (isset($_GET['money'])) include 'inc/money.php';
    else include 'inc/money_all.php';
    return;
}
petground_initialize((int)$ku['id']);

include_once 'inc/new_petground.php';
include_once 'inc/level.php';
include_once 'inc/level_all.php';
include_once 'inc/sell_animal.php';
include_once 'inc/buy_animal.php';
include_once 'inc/food.php';
include_once 'inc/food_all.php';
include_once 'inc/money.php';
include_once 'inc/money_all.php';
if (isset($_GET['sell_all'])) { include_once 'inc/sell_animal_all.php'; }
if (isset($_GET['buy_all'])) { include_once 'inc/buy_animal_all.php'; }
if(isset($_SESSION['err']))
{
echo err_game("Не хватает овощей в амбаре");
unset($_SESSION['err']);
}
if(isset($_GET['mypetfarm']) && $_GET['mypetfarm']=='sv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?mypetfarm"); exit;
}
if(isset($_GET['mypetfarm']) && $_GET['mypetfarm']=='rv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '0' WHERE `id` = '$ku[id]'");
header("Location:?mypetfarm"); exit;
}
echo "<a href='?mypetfarm&reflesh=".random_int(99999,99999999)."'><div class='event'><h1>Загоны</h1></div></a>";
echo "<div class='content'>";
echo "<div class='content block'>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ku['time_shmel']-$time)."</span></span></li>";
if($ku['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ku['time_yastreb']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";
$petDisplayPlaces = db_all('SELECT id, id_pet, level, time, time_money2 FROM kolhoz_petground WHERE id_user = ?', [(int)$ku['id']]);
if($ku['fooder']>0)
{
$count_gol=0;
foreach ($petDisplayPlaces as $post)
{
if (empty($post['id_pet'])) continue;
$max_time=$time+$post['level']*(3600*4);
$mezh_time=$max_time-$post['time'];
if($mezh_time>=4*3600)$count_gol++;
}
if($count_gol!=0)echo "<div><img width='16' height='16' src='images/icons/plate.png' alt='o'> <a href='?mypetfarm&food_all".csrf_q()."&once=".action_token_issue((int)$ku['id'], 'pet_food_all')."'>Накормить всех</a></div>";
}

$petUpgradeOneToken=action_token_issue((int)$ku['id'],'pet_upgrade_one');
$petUpgradeAllToken=action_token_issue((int)$ku['id'],'pet_upgrade_all');
$petIncomeSingleToken=action_token_issue((int)$ku['id'],'pet_income_single');
$petIncomeAllToken=action_token_issue((int)$ku['id'],'pet_income_all');
$petfarmDisplayCatalog=catalog_display_rows('pet');
if($ku['conveyor']>0 && !isset($_GET['moderate']))
{
$money2=0;
foreach ($petDisplayPlaces as $post)
{
if (empty($post['id_pet'])) continue;
$pet=$petfarmDisplayCatalog[(int)$post['id_pet']] ?? false;
if (!$pet) continue;
$d_money=intdiv((int)$post['time_money2'],14400);
if($d_money>0)
{
$nt=$post['time_money2']-($d_money*14400);
$count=1;
$count_conveyor_act=0;
$count_vet_act=0;
if(isset($conveyor_act))$count_conveyor_act=($count/100)*$conveyor_act;
if(isset($vet_act))$count_vet_act=($count/100)*$vet_ps_m;
$count=$count_conveyor_act+$count_vet_act+$count;

$money=($count*$pet['money'])*$d_money;
$money2=$money2+$money;
}
}
if($money2>0)echo "<div><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?mypetfarm&money_all".csrf_q()."&once=$petIncomeAllToken'>Продать все</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>".income_preview_format($money2)."</span></span></div>";
}
if($ku['sv']==0)echo "<img width='16' height='16' src='images/icons/down.png' alt='o'> <a href='?mypetfarm=sv".csrf_q()."'>Свернуть</a><br>";
if($ku['sv']==1)echo "<img width='16' height='16' src='images/icons/up.png' alt='o'> <a href='?mypetfarm=rv".csrf_q()."'>Развернуть</a><br>";
echo "<div class='ptm'><ul>";
foreach ($ku['sv']==1 ? array_slice($petDisplayPlaces,0,1) : $petDisplayPlaces as $post)
{
$pet=$petfarmDisplayCatalog[(int)$post['id_pet']] ?? false;
if ($post['id_pet'] != 0 && !$pet) {
    echo "<li><img width='48' height='48' src='images/dirt_new.jpg' alt='o' class='portrait'><div><span class='title'>Неизвестное животное</span></div><div style='clear:both'></div></li>";
    continue;
}

echo "<li><img width='48' height='48' src='".($post['id_pet']==0?"images/dirt_new.jpg":"images/pets/$pet[id].png")."' alt='o' class='portrait'>";
echo "<div>";
if($post['id_pet']==0)
{
echo "<img alt='o' width='16' height='16' src='images/icons/animal.png'> <a href='?mypetfarm&buy=$post[id]'>Купить животное</a>";
}
else
{
if(!isset($_GET['moderate']))
{
echo "<span class='title'>".hsc($pet['name'])."</span>";
if($post['time']>$time)echo "<span class='small minor'> (Сытость на ".time_left($post['time']-$time).")</span>";
}
if(isset($_GET['moderate']))
{
$salePrice=animal_sale_preview((string)$pet['cena']);
if ($salePrice !== null && $salePrice > 0) echo "<li><img alt='' width='16' height='16' src='images/icons/money.png'> <a href='?mypetfarm&sell=$post[id]'>Продать животное</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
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
echo "<li><img alt='' width='16' height='16' src='images/icons/up.png'> <a href='?mypetfarm&level=$post[id]".csrf_q()."&once=$petUpgradeOneToken'>Увеличить ёмкость</a> за <span><img
width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$post[next_level] тыс.</span></span>
<span class='small minor'>(с $post[level] до $post[next_level])</span></li>
<li><img alt='' width='16' height='16' src='images/icons/up.png'> <a href='?mypetfarm&level_all=$post[id]".csrf_q()."&once=$petUpgradeAllToken'>Увеличить ёмкость</a> за <span><img
width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$money_all_levels тыс.</span></span>
<span class='small minor'>(с $post[level] до 20)</span></li>";
}
}
else
{
echo "</div><div>";
$d_money=intdiv((int)$post['time_money2'],14400);
if($d_money>0)
{
$nt=$post['time_money2']-($d_money*14400);
$count=1;
$count_conveyor_act=0;
$count_vet_act=0;
if(isset($conveyor_act))$count_conveyor_act=($count/100)*$conveyor_act;
if(isset($vet_act))$count_vet_act=($count/100)*$vet_ps_m;
$count=$count_conveyor_act+$count_vet_act+$count;

$money=($count*$pet['money'])*$d_money;
echo "<img width='16' height='16' src='images/icons/money.png' alt='o'> <a class='' href='?mypetfarm&money=$post[id]".csrf_q()."&once=$petIncomeSingleToken'>Продать</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>".income_preview_format($money)."</span></span>";
}
else
{
$max_time=$time+$post['level']*(3600*4);
$mezh_time=$max_time-$post['time'];
if($mezh_time>=4*3600)echo "<img width='16' height='16' src='images/icons/plate.png' alt='o'> <a class='' href='?mypetfarm&food=$post[id]'><span>Покормить</span></a>";
}
}
}
echo "</div>";
echo "<div style='clear:both'></div></li>";
}
if(count($petDisplayPlaces)<40)echo "<li><img width='48' height='48' src='images/dirt_new.jpg' alt='o' class='portrait'><div><span class='title'>Новый загон</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?mypetfarm&new_petground'>Купить</a>
за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".cpg(count($petDisplayPlaces))."</span> рубинов</span></div><div style='clear:both'></div></li>";
echo "</ul></div>";
if (array_filter($petDisplayPlaces, static fn(array $place): bool => (string)$place['id_pet'] === '0')) echo "<div><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?mypetfarm&buy_all'>Купить всех животных</a>";
if(isset($_GET['moderate']))
{
$saleInfo=db_fetch_array(db_querll('SELECT COUNT(*) AS n, CASE WHEN COALESCE(SUM(p.cena),0) >= 9007199254740992 THEN 0 ELSE 1 END AS available, CAST(GREATEST(TRUNCATE(COALESCE(SUM(p.cena),0)/2,0),0) AS CHAR) AS payout FROM kolhoz_petground g JOIN kolhoz_pet p ON p.id=g.id_pet WHERE g.id_user=?', [(int)$ku['id']]));
if($saleInfo && $saleInfo['n'] > 0 && $saleInfo['available'] && $saleInfo['payout'] !== '0')
echo "<li><img alt='' width='16' height='16' src='images/icons/money.png'> <a href='?mypetfarm&moderate&sell_all'>Продать всех животных</a> за <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>".$saleInfo['payout']."</span></span></li>";
elseif($saleInfo && $saleInfo['n'] > 0) echo "<li>Продажа всех сейчас недоступна</li>";
}
echo "<div class='ptm'><img alt='o' width='16' height='16' src='images/icons/moderate.png'> <a href='?mypetfarm&moderate'>Управление</a></div></div>";
include_once 'inc/foot.php';
?>