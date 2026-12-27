<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id'],$ku['level']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog_image.php';
require_once __DIR__ . '/lib/catalog.php';
require_once __DIR__ . '/lib/action_token.php';
if($ku['level']<30){
echo "<div class='content'>";
echo "<div class='content block'>";
echo"Доступ с 30 уровня";
include_once 'inc/foot.php';
exit;
}
// Независимые действия не должны выполняться в одном запросе до инициализации.
$pondActionKeys=['change_plant','change_soil','cultivator_all','cultivator','harvest_all','harvest',
    'seat_all','seat','soil_all','soil','water_all','water','clean_grounds','new_ground'];
$pondActionCount=count(array_intersect($pondActionKeys,array_keys($_GET)));
if (isset($_GET['f_myfarm']) && in_array($_GET['f_myfarm'],['sv','rv'],true)) $pondActionCount++;
if ($pondActionCount>1) {
    csrf_check();
    http_response_code(400);
    return;
}
unset($pondActionKeys,$pondActionCount);
// Проверяем явные действия до автоматического добора начальных прудов.
if (isset($_GET['cultivator']) || isset($_GET['cultivator_all']) ||
    isset($_GET['harvest']) || isset($_GET['harvest_all']) ||
    (isset($_GET['select']) && (isset($_GET['seat']) || isset($_GET['change_plant']))) ||
    (isset($_GET['f_myfarm']) && in_array($_GET['f_myfarm'], ['sv', 'rv'], true))) {
    csrf_check();
}
// Очистка прудов проверяет claim до автоматического добора.
if (isset($_GET['cultivator']) || isset($_GET['cultivator_all'])) {
    if (isset($_GET['cultivator'])) include 'inc/f_myfarm/cultivator.php';
    else include 'inc/f_myfarm/cultivator_all.php';
    return;
}
// Вылов проверяет claim до автоматического добора прудов.
if (isset($_GET['harvest']) || isset($_GET['harvest_all'])) {
    if (isset($_GET['harvest'])) include 'inc/f_myfarm/harvest.php';
    else include 'inc/f_myfarm/harvest_all.php';
    return;
}
// Полив проверяет claim до добора мест; добор откатывается вместе с действием.
if (isset($_GET['water']) || isset($_GET['water_all'])) {
    csrf_check();
    if (isset($_GET['water'])) include 'inc/f_myfarm/water.php';
    else include 'inc/f_myfarm/water_all.php';
    return;
}
require_once __DIR__ . '/lib/pond_initialization.php';
if (isset($_GET['new_ground'],$_GET['ok'])) {
    csrf_check();
    include_once 'inc/f_myfarm/new_ground.php';
    return;
}
if (isset($_GET['clean_grounds'],$_GET['ok'])) {
    csrf_check();
    include_once 'inc/f_myfarm/clean_grounds.php';
    return;
}
// Выбор мальков проверяет claim до начального добора.
if (isset($_GET['change_plant']) && (isset($_GET['select']) || isset($_GET['once']))) {
    csrf_check();
    include 'inc/f_myfarm/change_plant.php';
    return;
}
// Одиночная посадка подтверждается до начального добора.
if (isset($_GET['seat']) && (isset($_GET['select']) || isset($_GET['once']))) {
    csrf_check();
    include 'inc/f_myfarm/seat.php';
    return;
}
// Посадка проверяет claim до добора прудов и проводит его в общей транзакции.
if (isset($_GET['seat_all']) && (isset($_GET['once']) || isset($_GET['select']) || (int)$ku['last_plant_f']!==0)) {
    csrf_check();
    include_once 'inc/f_myfarm/seat_all.php';
    return;
}
// Подкормка и выбор корма проверяют claim под player lock до добора прудов.
if ((isset($_GET['soil']) && (isset($_GET['select']) || isset($_GET['once']))) ||
    (isset($_GET['soil_all']) && (isset($_GET['select']) || isset($_GET['once']) || (int)$ku['last_soil_f']!==0)) ||
    (isset($_GET['change_soil']) && (isset($_GET['select']) || isset($_GET['once'])))) {
    csrf_check();
    if (isset($_GET['soil'])) include 'inc/f_myfarm/soil.php';
    elseif (isset($_GET['soil_all'])) include 'inc/f_myfarm/soil_all.php';
    else include 'inc/f_myfarm/change_soil.php';
    return;
}
pond_initialize((int)$ku['id']);

if($ku['level']<2)
{
echo "<div class='content'>";echo "<div class='content block'>";echo'<img src="images/smiles/owibochka.gif" alt="*"></images>Пруды доступны со 2-го уровня!';
include_once 'inc/foot.php';
echo "</div></div>";
exit;
}
if(isset($_GET['f_myfarm']) && $_GET['f_myfarm']=='sv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?f_myfarm"); exit;
}
if(isset($_GET['f_myfarm']) && $_GET['f_myfarm']=='rv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '0' WHERE `id` = '$ku[id]'");
header("Location:?f_myfarm"); exit;
}
include_once 'inc/f_myfarm/change_plant.php';
include_once 'inc/f_myfarm/change_soil.php';
include_once 'inc/f_myfarm/cultivator_all.php';
include_once 'inc/f_myfarm/cultivator.php';
include_once 'inc/f_myfarm/harvest_all.php';
include_once 'inc/f_myfarm/harvest.php';
include_once 'inc/f_myfarm/seat_all.php';
include_once 'inc/f_myfarm/seat.php';
include_once 'inc/f_myfarm/soil_all.php';
include_once 'inc/f_myfarm/soil.php';
include_once 'inc/f_myfarm/water_all.php';
include_once 'inc/f_myfarm/water.php';
include_once 'inc/f_myfarm/clean_grounds.php';
include_once 'inc/f_myfarm/new_ground.php';
echo "<div class='event'><h1>Пруды</h1></div>";
if(isset($_SESSION['cp']))
{
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Бесплатная очистка прудов будет доступна через ".time_left($ku['time_cp']-$time)."</span></li></ul></div>";
unset($_SESSION['cp']);
}
echo "<div class='content'>";
echo "<div class='content block'>";
echo "<div><img width='16' height='16' src='images/icons/refresh.png' alt='o'> <a href='?f_myfarm&reflesh=".random_int(99999,99999999)."'>Обновить</a></div>";

if($ku['hydropinics_time']>$time)echo "<li><img width='16' height='16' src='images/icons/hydropinics.png' alt='o'> <a class='epic' href='?shop=hydropinics'>Гидропоника</a><span class='minor'> $ku[hydropinics_type]% на <span>".time_left($ku['hydropinics_time']-$time)."</span></span></li>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if(isset($ku['gruz_time']) && $ku['gruz_time']>$time)echo "<li><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a class='epic' href='?shop=gruz'>Погрузчик</a><span class='minor'> на <span>".time_left($ku['gruz_time']-$time)."</span></span></li>";
if($ku['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ku['time_shmel']-$time)."</span></span></li>";
if($ku['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ku['time_yastreb']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";

if($ku['trofim_time']>$time)echo "<li><img width='16' height='16' alt='' src='images/gardeners/fisherman.png'> <a class='epic' href='?shop=trofim'>Трофим</a><span class='minor'> на <span>".time_left($ku['trofim_time']-$time)."</span></span></li>";
//массовые действия
$pondDisplayFish=catalog_display_rows('fish');
$pondReadyRows=db_all("SELECT `id_plant`, (`time` < ? OR `time` = ?) AS `harvest_ready`, (`soil` = '0' AND (`time_soil` = ? OR `time_soil` < ?) AND `time` > ?) AS `feed_ready`, ((`time_water` = ? OR `time_water` < ?) AND `time` > ? AND (`soil` = '0' AND `time_soil` > ? OR `soil` = '1')) AS `water_ready` FROM `kolhoz_ground_f` WHERE `id_user` = ? AND `id_plant` != '0'", [$time,$time,$time,$time,$time,$time,$time,$time,$time,(int)$ku['id']]);
$pondHarvestReady=$pondFeedReady=$pondWaterReady=false;
foreach ($pondReadyRows as $pondReadyRow) {
    if (!isset($pondDisplayFish[(int)$pondReadyRow['id_plant']])) continue;
    $pondHarvestReady=$pondHarvestReady || (int)$pondReadyRow['harvest_ready']===1;
    $pondFeedReady=$pondFeedReady || (int)$pondReadyRow['feed_ready']===1;
    $pondWaterReady=$pondWaterReady || (int)$pondReadyRow['water_ready']===1;
}
unset($pondReadyRows,$pondReadyRow);
$pondHarvestAllToken=($pondHarvestReady && $ku['harvester_f']>0) ? action_token_issue((int)$ku['id'],'pond_harvest_all') : '';
$pondHarvestSingleToken=action_token_issue((int)$ku['id'],'pond_harvest_single');
if($pondHarvestReady && $ku['harvester_f']>0)echo "<div><img width='16' height='16' src='images/fish/feed_feesh.png' alt='o'> <a href='?f_myfarm&harvest_all".csrf_q()."&once=$pondHarvestAllToken'>Выловить всех</a></div>";

if($pondFeedReady && $ku['soiler_f']>0)echo "<div><img width='16' height='16' src='images/fish/feed_feesh.png' alt='o'> <a href='?f_myfarm&soil_all".csrf_q().($ku['last_soil_f']!=0?'&once='.action_token_issue((int)$ku['id'],'pond_soil_all'):'')."'>Подкормить всех</a></div>";

if($pondWaterReady && $ku['irregate_f']>0) {
$pondWaterAllToken=action_token_issue((int)$ku['id'],'pond_water_all');
echo "<div><img width='16' height='16' src='images/icons/water.png' alt='o'> <a href='?f_myfarm&water_all".csrf_q()."&once=$pondWaterAllToken'>Аэрировать все</a></div>";
}

if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND `cultivator` = '1'"),0)!=0 && $ku['seeder_f']>0){
$pondSeatLinkToken=$ku['last_plant_f']!=0?'&once='.action_token_issue((int)$ku['id'],'pond_seat_all'):'';
echo "<div><img width='16' height='16' src='images/icons/fish.png' alt='o'> <a href='?f_myfarm&seat_all".csrf_q()."$pondSeatLinkToken'>Запустить всех</a></div>";
}

$pondCultivateAllToken=action_token_issue((int)$ku['id'],'pond_cultivate_all');
$pondCultivateSingleToken=action_token_issue((int)$ku['id'],'pond_cultivate_single');
$pondSeatSingleToken=action_token_issue((int)$ku['id'],'pond_seat_single');
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator` = '0'"),0)!=0 && $ku['cultivator_f']>0)echo "<div><img width='16' height='16' src='images/fish/ss-dg.png' alt='o'> <a href='?f_myfarm&cultivator_all".csrf_q()."&once=$pondCultivateAllToken'>Очистить все</a></div>";
if($ku['sv']==0)echo "<img width='16' height='16' src='images/icons/down.png' alt='o'> <a href='?f_myfarm=sv".csrf_q()."'>Свернуть</a><br>";
if($ku['sv']==1)echo "<img width='16' height='16' src='images/icons/up.png' alt='o'> <a href='?f_myfarm=rv".csrf_q()."'>Развернуть</a><br>";
echo "<ul>";
if($ku['sv']==1){
$q=db_querll("SELECT * FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]' LIMIT 1");
}else{
$q=db_querll("SELECT * FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]'");
}

$pondWaterSingleToken=action_token_issue((int)$ku['id'],'pond_water_single');
$ls = $ku['last_soil_f'] != 0 ? db_row('SELECT id, name FROM kolhoz_korm WHERE id = ?', [(int)$ku['last_soil_f']]) : null;
while($post=db_fetch_array($q))
{
unset($plant);
if ($post['id_plant'] != 0) {
    $plant = $pondDisplayFish[(int)$post['id_plant']] ?? false;
    if (!$plant) {
        echo "<li><img width='48' height='48' src='images/fish/ozero_chist.png' alt='o' class='portrait'><div><span class='title'>Неизвестная рыба</span></div><div style='clear:both'></div></li>";
        continue;
    }
}

echo "<li><img width='48' height='48' src='".(!isset($plant)?"".($post['cultivator']==1?"images/fish/ozero_chist.png":"images/fish/ozero_durty.png")."":hsc(catalog_image('fish', $plant['id'])))."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant)?"<span class='title'>".($post['cultivator']==1?"Чистый пруд":"Грязный пруд")."</span>":"<span  class='title'>".hsc($plant['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Вылов через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
echo "</div>";
echo "<div>";
if(isset($plant))
{
if($post['time']<=$time)
{
echo "<img width='16' height='16' src='images/fish/feed_feesh.png' alt='o'> <a href='?f_myfarm&harvest=$post[id]".csrf_q()."&once=$pondHarvestSingleToken'>Выловить рыбу</a>";
}
else
{
echo "<div class='small minor'>".($post['time_soil']<=$time && $post['soil']==0 && $post['time']>$time?"<img width='16' height='16' src='images/fish/feed_feesh.png' alt='o'> ".(isset($ls)?"<a href='?f_myfarm&soil=$post[id]&select=$ls[id]".csrf_q()."&once=".action_token_issue((int)$ku['id'],'pond_soil:'.(int)$post['id'])."'>Применить
<span>".hsc($ls['name'])."</span></a>, <a href='?f_myfarm&soil=$post[id]'><span>выбрать
корм</span></a>":"<a href='?f_myfarm&soil=$post[id]'>Подкормить</a>")."":"".($post['soil']==0 && $post['time']>$time?"Подкормить через ".time_left($post['time_soil']-$time)."":null)."")."</div>";
echo "<div class='small minor'>".($post['time_water']>$time && $post['time']>$time?"Аэрация через ".time_left($post['time_water']-$time)."":"".($post['time']>$time?"".($post['soil']==0 && $post['time_soil']>$time || $post['soil']==1?"<img alt='' width='16' height='16' src='images/icons/water.png'> <a href='?f_myfarm&water=$post[id]".csrf_q()."&once=$pondWaterSingleToken'>Аэрировать</a>":null)."":null)."")."</div>";
}
}
else
{
echo "<span>";
if($ku['last_plant_f']!=0 && isset($pondDisplayFish[(int)$ku['last_plant_f']]))$lp=$pondDisplayFish[(int)$ku['last_plant_f']];
echo "".($post['cultivator']==1?"<img width='16' height='16' src='images/icons/fish.png' alt='o'> ".(isset($lp)?"<a href='?f_myfarm&seat=$post[id]&select=$lp[id]".csrf_q()."&once=$pondSeatSingleToken'>Запустить <span>".hsc($lp['name'])."</span></a>, <a href='?f_myfarm&seat=$post[id]'><span>выбрать малька</span></a>":"<a href='?f_myfarm&seat=$post[id]'>Запустить</a>")."":"<img width='16' height='16' src='images/fish/ss-dg.png' alt='o'> <a href='?f_myfarm&cultivator=$post[id]".csrf_q()."&once=$pondCultivateSingleToken'><span style='title'>Очистить</span></a>")."";
echo "</span>";
}
if(isset($plant))unset($plant);
echo "</div><div style='clear:both'></div></li>";
}



if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]'"),0)<45)echo "<li><img width='48' height='48' src='images/fish/ozero_chist.png' alt='o' class='portrait'><div><span class='title'>Новый пруд</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?f_myfarm&new_ground'>Купить</a> за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>".cpg(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = '$ku[id]'"),0))."</span> рубинов</span></div><div style='clear:both'></div></li>";
if($ku['last_plant_f']!=0 && isset($pondDisplayFish[(int)$ku['last_plant_f']]))$lp=$pondDisplayFish[(int)$ku['last_plant_f']];


echo "<ul class='ptm'><li><img width='16' height='16' src='images/icons/fish.png' alt='o'> <a href='?f_myfarm&change_plant'>Сменить мальков</a>: <span>".(isset($lp)?"".hsc($lp['name'])."":"-")."</span></li>";

echo "<li><img width='16' height='16' src='images/fish/feed_feesh.png' alt='o'> <a href='?f_myfarm&change_soil'>Сменить корм</a>: <span>".(isset($ls)?"".hsc($ls['name'])."":"-")."</span></li>";
echo "".($ku['time_cp']>$time?"<li><img width='16' height='16' src='images/icons/cross.png' alt='o'> До бесплатной очистки: <span>".time_left($ku['time_cp']-$time)."</span></li><li><span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?f_myfarm&clean_grounds'><span>Очистить пруды</span></a>(<span>Стоимость</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
class='title'>".($ku['count_cp']*10)."</span></span>)</span></li>":"<li><img width='16' height='16' src='images/fish/sc-clr-ll.png' alt='o'> <a href='?f_myfarm&clean_grounds'>Очистить пруды</a></li>")."</ul>";
if(isset($mc))echo "<li><img width='16' height='16' src='images/icons/heli4n.png' alt='o'> <a href='?collective=$mc[id]&hangar'>Вызвать вертолет</a></li>";
echo '</ul>';
include_once 'inc/foot.php';
?>
