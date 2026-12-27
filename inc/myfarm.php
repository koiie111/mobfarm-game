<?php
require_once __DIR__ . '/lib/plant_availability.php';
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/catalog.php';
// Независимые действия не должны выполняться последовательно в одном запросе.
$farmActionKeys=['gos','change_plant','change_soil','cultivator_all','cultivator',
    'harvest_all','harvest','seat_all','seat','soil_all','soil','water_all','water',
    'clean_grounds','new_ground'];
$farmActionCount=count(array_intersect($farmActionKeys,array_keys($_GET)));
if (isset($_GET['myfarm']) && in_array($_GET['myfarm'],['sv','rv'],true)) $farmActionCount++;
if ($farmActionCount>1) {
    csrf_check();
    http_response_code(400);
    return;
}
unset($farmActionKeys,$farmActionCount);
// Выбор растения подтверждается до добора мест.
if (isset($_GET['change_plant']) && (isset($_GET['select']) || isset($_GET['once']))) {
    csrf_check();
    include 'inc/change_plant.php';
    return;
}
// Полив проверяет claim до добора мест; добор откатывается вместе с действием.
if (isset($_GET['water']) || isset($_GET['water_all'])) {
    csrf_check();
    if (isset($_GET['water'])) include 'inc/water.php';
    else include 'inc/water_all.php';
    return;
}
// Удобрение проверяет CSRF и claim до чтения состояния мест.
if ((isset($_GET['soil']) && (isset($_GET['select']) || isset($_GET['once']))) ||
    (isset($_GET['soil_all']) && (isset($_GET['select']) || isset($_GET['once']) || (int)$ku['last_soil']!==0)) ||
    (isset($_GET['change_soil']) && (isset($_GET['select']) || isset($_GET['once'])))) {
    csrf_check();
    if (isset($_GET['soil'])) include 'inc/soil.php';
    elseif (isset($_GET['soil_all'])) include 'inc/soil_all.php';
    else include 'inc/change_soil.php';
    return;
}
if(isset($_GET['gos']))
{
    csrf_check();
    require_once 'inc/lib/farm_order_choice.php';
    farm_order_choose((int)$ku['id'],(int)$_GET['gos'],$_GET['once'] ?? null);
    if (http_response_code()===409) return;
    header('Location:?myfarm');
    exit;
}
if(isset($_GET['myfarm']) && $_GET['myfarm']=='sv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?myfarm"); exit;
}
if(isset($_GET['myfarm']) && $_GET['myfarm']=='rv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '0' WHERE `id` = '$ku[id]'");
header("Location:?myfarm"); exit;
}
include_once 'inc/change_plant.php';
include_once 'inc/change_soil.php';
include_once 'inc/cultivator_all.php';
include_once 'inc/cultivator.php';
include_once 'inc/harvest_all.php';
include_once 'inc/harvest.php';
include_once 'inc/seat_all.php';
include_once 'inc/soil_all.php';
include_once 'inc/soil.php';
include_once 'inc/water_all.php';
include_once 'inc/water.php';
include_once 'inc/clean_grounds.php';
include_once 'inc/new_ground.php';

echo "<div class='event'><h1>Грядки</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
echo "<img width='16' height='16' src='images/icons/refresh.png' alt='o'> <a href='?myfarm&reflesh=".random_int(99999,99999999)."'>Обновить</a><br>";
if($ku['hydropinics_time']>$time)echo "<li><img width='16' height='16' src='images/icons/hydropinics.png' alt='o'> <a class='epic' href='?shop=hydropinics'>Гидропоника</a><span class='minor'> $ku[hydropinics_type]% на <span>".time_left($ku['hydropinics_time']-$time)."</span></span></li>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/pugalo.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['vetriak_time']>$time)echo "<li><img width='16' height='16' src='images/vetriak.png' alt='o'> <a class='epic' href='?shop=vetriak'>Ветряк</a><span class='minor'> на <span>".time_left($ku['vetriak_time']-$time)."</span></span></li>";

if($ku['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ku['time_shmel']-$time)."</span></span></li>";
if($ku['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ku['time_yastreb']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";
if($ku['garden_time']>$time)echo "<li><img width='16' height='16' alt='' src='images/icons/gardener".$ku['gardener'].".png'> <a class='epic' href='?shop=gardener&id=".$ku['gardener']."'>Садовник ".([1=>'Молчан',2=>'Казимир',3=>'Ярило'][(int)$ku['gardener']] ?? '')."</a><span class='minor'> на <span>".time_left($ku['garden_time']-$time)."</span></span></li>";
include_once 'inc/seat.php';
if(isset($_SESSION['cp']))
{
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Бесплатная очистка грядок будет доступна через ".time_left($ku['time_cp']-$time)."</span></li></ul></div>";
unset($_SESSION['cp']);
}
$farmDisplayPlaces = db_all('SELECT id, id_plant, cultivator, soil, time, time_soil, time_water FROM kolhoz_ground WHERE id_user = ?', [(int)$ku['id']]);
$farmDisplayPlants = catalog_display_rows('plant');
$farmReady = ['harvest'=>false, 'soil'=>false, 'water'=>false, 'seat'=>false, 'cultivate'=>false];
foreach ($farmDisplayPlaces as $post) {
    if (!$post['id_plant']) {
        if ($post['cultivator']==1) $farmReady['seat']=true;
        elseif ($post['cultivator']==0 && $post['time'] <= $time) $farmReady['cultivate']=true;
    } elseif ($post['time'] <= $time) {
        $farmReady['harvest']=true;
    } elseif ($post['soil']==0 && $post['time_soil'] <= $time) {
        $farmReady['soil']=true;
    } elseif ($post['time_water'] <= $time && ($post['soil']==1 || ($post['soil']==0 && $post['time_soil'] > $time))) {
        $farmReady['water']=true;
    }
}
if($farmReady['harvest'] && $ku['harvester']>0) {
    $farmPageHarvestToken=action_token_issue((int)$ku['id'], 'farm_harvest_all');
    echo "<div><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?myfarm&harvest_all".csrf_q()."&once=$farmPageHarvestToken'>Собрать все</a></div>";
    unset($farmPageHarvestToken);
}
if($farmReady['soil'] && $ku['soiler']>0) {
    $farmPageSoilToken=$ku['last_soil']!=0 ? '&once='.action_token_issue((int)$ku['id'],'farm_soil_all') : '';
    echo "<div><img width='16' height='16' src='images/icons/soil.png' alt='o'> <a href='?myfarm&soil_all".csrf_q()."$farmPageSoilToken'>Удобрить все</a></div>";
    unset($farmPageSoilToken);
}
if($farmReady['water'] && $ku['irregate']>0) {
    $farmPageWaterToken=action_token_issue((int)$ku['id'], 'farm_water_all');
    echo "<div><img width='16' height='16' src='images/icons/water.png' alt='o'> <a href='?myfarm&water_all".csrf_q()."&once=$farmPageWaterToken'>Полить все</a></div>";
    unset($farmPageWaterToken);
}
if($farmReady['seat'] && $ku['seeder']>0) {
    $farmPageSeatToken=farm_can_plant((int)$ku['last_plant']) ? '&once='.action_token_issue((int)$ku['id'], 'farm_seat_all') : '';
    echo "<div><img width='16' height='16' src='images/icons/seat.png' alt='o'> <a href='?myfarm&seat_all".csrf_q()."$farmPageSeatToken'>Засеять все</a></div>";
    unset($farmPageSeatToken);
}
if($farmReady['cultivate'] && $ku['cultivator']>0) {
    $farmPageCultivateToken=action_token_issue((int)$ku['id'], 'farm_cultivate_all');
    echo "<div><img width='16' height='16' src='images/icons/dig.png' alt='o'> <a href='?myfarm&cultivator_all".csrf_q()."&once=$farmPageCultivateToken'>Вскопать все</a></div>";
    unset($farmPageCultivateToken);
}

if($ku['sv']==0)echo "<img width='16' height='16' src='images/icons/down.png' alt='o'> <a href='?myfarm=sv".csrf_q()."'>Свернуть</a><br>";
if($ku['sv']==1)echo "<img width='16' height='16' src='images/icons/up.png' alt='o'> <a href='?myfarm=rv".csrf_q()."'>Развернуть</a><br>";
echo "<ul>";
$farmPageSingleWaterToken=action_token_issue((int)$ku['id'], 'farm_water_single');
$farmPageSingleCultivateToken=action_token_issue((int)$ku['id'], 'farm_cultivate_single');
$farmPageSingleHarvestToken=action_token_issue((int)$ku['id'], 'farm_harvest_single');
$farmPageSingleSeatToken=action_token_issue((int)$ku['id'], 'farm_seat_single');

////ГРЯДКИ

$farmDisplaySoils=$ku['last_soil']!=0 ? catalog_display_rows('soil') : [];
foreach ($ku['sv']==1 ? array_slice($farmDisplayPlaces,0,1) : $farmDisplayPlaces as $post)
{
unset($plant);
echo "<li>";
if($post['id_plant']!=0 && ($farmDisplayPlant=($farmDisplayPlants[(int)$post['id_plant']] ?? null))!==null)$plant=$farmDisplayPlant;
if ((int)$post['id_plant'] !== 0 && !isset($plant)) {
    echo "<li><img width='48' height='48' src='images/dirt2_new.jpg' alt='' class='portrait'><div><span class='title'>Неизвестное растение</span></div><div style='clear:both'></div></li>";
    continue;
}

echo "<li><img width='48' height='48' src='".(!isset($plant)?"".($post['cultivator']==1?"images/dirt_new.jpg":"images/dirt2_new.jpg")."":"images/plants/$plant[id].png")."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant)?"<span class='title'>".($post['cultivator']==1?"Земля, готовая к посеву":"Необработанная земля")."</span>":"<span  class='title'>".hsc($plant['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Урожай через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
echo "</div>";
echo "<div>";
if(isset($plant))
{
if($post['time']<=$time)
{
echo "<img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?myfarm&harvest=$post[id]".csrf_q()."&once=$farmPageSingleHarvestToken'>Собрать урожай</a>";
}
else
{
if($ku['last_soil']!=0 && isset($farmDisplaySoils[(int)$ku['last_soil']]))$ls=$farmDisplaySoils[(int)$ku['last_soil']];
$farmPageSoilSingleToken=($post['time_soil']<=$time && $post['soil']==0 && isset($ls)) ? action_token_issue((int)$ku['id'],'farm_soil:'.(int)$post['id']) : '';
echo "<div class='small minor'>".($post['time_soil']<=$time && $post['soil']==0 && $post['time']>$time?"<img width='16' height='16' src='images/icons/soil.png' alt='o'> ".(isset($ls)?"<a href='?myfarm&soil=$post[id]&select=$ls[id]".csrf_q()."&once=$farmPageSoilSingleToken'>Применить
<span>".hsc($ls['name'])."</span></a>, <a href='?myfarm&soil=$post[id]'><span>выбрать
удобрение</span></a>":"<a href='?myfarm&soil=$post[id]'>Удобрить</a>")."":"".($post['soil']==0 && $post['time']>$time?"Удобрение через ".time_left($post['time_soil']-$time)."":null)."")."</div>";
echo "<div class='small minor'>".($post['time_water']>$time && $post['time']>$time?"Полив через ".time_left($post['time_water']-$time)."":"".($post['time']>$time?"".($post['soil']==0 && $post['time_soil']>$time || $post['soil']==1?"<img alt='' width='16' height='16' src='images/icons/water.png'> <a href='?myfarm&water=$post[id]".csrf_q()."&once=$farmPageSingleWaterToken'>Полить</a>":null)."":null)."")."</div>";
}
}
else
{
echo "<span>";
if(farm_can_plant((int)$ku['last_plant']) && ($farmDisplayLast=($farmDisplayPlants[(int)$ku['last_plant']] ?? null))!==null)$lp=$farmDisplayLast;
echo "".($post['cultivator']==1?"<img width='16' height='16' src='images/icons/seat.png' alt='o'> ".(isset($lp)?"<a href='?myfarm&seat=$post[id]&select=$lp[id]".csrf_q()."&once=$farmPageSingleSeatToken'>Посадить <span>".hsc($lp['name'])."</span></a>, <a href='?myfarm&seat=$post[id]'><span>выбрать семена</span></a>":"<a href='?myfarm&seat=$post[id]'>Посадить</a>")."":"<img width='16' height='16' src='images/icons/dig.png' alt='o'> <a href='?myfarm&cultivator=$post[id]".csrf_q()."&once=$farmPageSingleCultivateToken'><span style='title'>Вскопать</span></a>")."";
echo "</span>";
}
if(isset($plant))unset($plant);
echo "</div><div style='clear:both'></div></li>";
}
if(count($farmDisplayPlaces)<40)echo "<li><img width='48' height='48' src='images/dirt_new.jpg' alt='o' class='portrait'><div><span class='title'>Новая земля</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?myfarm&new_ground'>Купить</a> за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>".cpg(count($farmDisplayPlaces))."</span> рубинов</span></div><div style='clear:both'></div></li>";
if(farm_can_plant((int)$ku['last_plant']) && ($farmDisplayLast=($farmDisplayPlants[(int)$ku['last_plant']] ?? null))!==null)$lp=$farmDisplayLast;
if($ku['last_soil']!=0 && isset($farmDisplaySoils[(int)$ku['last_soil']]))$ls=$farmDisplaySoils[(int)$ku['last_soil']];
if (isset($mc['id'])) {
?>
<img width='16' height='16' src='images/icons/heli4n.png' alt='o'> <a href='?collective=<?php  echo $mc['id'];?>&hangar'>Вызвать вертолёт</a><br>
<?php 
}
echo "<ul class='ptm'><li><img width='16' height='16' src='images/icons/seat.png' alt='o'> <a href='?myfarm&change_plant'>Сменить растение</a>: <span>".(isset($lp)?"".hsc($lp['name'])."":"-")."</span></li>";
echo "<li><img width='16' height='16' src='images/icons/soil.png' alt='o'> <a href='?myfarm&change_soil'>Сменить удобрение</a>: <span>".(isset($ls)?"".hsc($ls['name'])."":"-")."</span></li>";
echo "".($ku['time_cp']>$time?"<li><img width='16' height='16' src='images/icons/cross.png' alt='o'> До бесплатной очистки: <span>".time_left($ku['time_cp']-$time)."</span></li><li><span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?myfarm&clean_grounds'><span>Очистить грядки</span></a>(<span>Стоимость</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
class='title'>".($ku['count_cp']*10)."</span></span>)</span></li>":"<li><img width='16' height='16' src='images/icons/cross.png' alt='o'> <a href='?myfarm&clean_grounds'>Очистить грядки</a></li>")."</ul></div>";
include_once 'inc/foot.php';
?>