<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/catalog.php';
// Несколько независимых действий не выполняются в одном запросе.
$cellarActionKeys=['gos','change_plant2','change_soil2','cultivator_all2','cultivator2',
    'harvest_all2','harvest2','seat_all2','seat2','soil_all2','soil2','water_all2','water2',
    'clean_polks','new_polka2'];
$cellarActionCount=count(array_intersect($cellarActionKeys,array_keys($_GET)));
if (isset($_GET['mycellar']) && in_array($_GET['mycellar'],['sv','rv'],true)) $cellarActionCount++;
if ($cellarActionCount>1) {
    csrf_check();
    http_response_code(400);
    return;
}
unset($cellarActionKeys,$cellarActionCount);
// До начального добора проверяем любое действие, которое может менять состояние.
$cellarWriteRequested=isset($_GET['gos']) || isset($_GET['cultivator_all2']) || isset($_GET['cultivator2'])
    || isset($_GET['harvest_all2']) || isset($_GET['harvest2']) || isset($_GET['water_all2']) || isset($_GET['water2'])
    || (isset($_GET['select']) && (isset($_GET['seat2']) || isset($_GET['soil2']) || isset($_GET['change_plant2']) || isset($_GET['change_soil2'])))
    || (isset($_GET['seat_all2']) && (isset($_GET['once']) || isset($_GET['select']) || (int)($ku['last_plant2'] ?? 0)!==0))
    || (isset($_GET['soil_all2']) && (isset($_GET['select']) || (int)($ku['last_soil2'] ?? 0)!==0))
    || (isset($_GET['ok']) && (isset($_GET['new_polka2']) || isset($_GET['clean_polks'])))
    || (isset($_GET['mycellar']) && in_array($_GET['mycellar'],['sv','rv'],true));
if ($cellarWriteRequested) csrf_check();
unset($cellarWriteRequested);
if($ku['level']<10){
echo "<div class='content block'>Доступ с 10 уровня!</div>";
include_once('inc/foot.php');
exit;}

// Выбор растения подтверждается до добора мест.
if (isset($_GET['change_plant2']) && (isset($_GET['select']) || isset($_GET['once']))) {
    csrf_check();
    include 'inc/change_plant2.php';
    return;
}
// Одиночные протирка и сбор проверяют claim до начального добора.
if (isset($_GET['cultivator2']) || isset($_GET['harvest2'])) {
    csrf_check();
    if (isset($_GET['cultivator2'])) include 'inc/cultivator2.php';
    else include 'inc/harvest2.php';
    return;
}
// Полив проверяет claim до добора мест; добор откатывается вместе с действием.
if (isset($_GET['water2']) || isset($_GET['water_all2'])) {
    csrf_check();
    if (isset($_GET['water2'])) include 'inc/water2.php';
    else include 'inc/water_all2.php';
    return;
}
// Удобрение проверяет CSRF и claim до добора полок и чтения состояния мест.
if ((isset($_GET['soil2']) && (isset($_GET['select']) || isset($_GET['once']))) ||
    (isset($_GET['soil_all2']) && (isset($_GET['select']) || isset($_GET['once']) || (int)$ku['last_soil2']!==0)) ||
    (isset($_GET['change_soil2']) && (isset($_GET['select']) || isset($_GET['once'])))) {
    csrf_check();
    if (isset($_GET['soil2'])) include 'inc/soil2.php';
    elseif (isset($_GET['soil_all2'])) include 'inc/soil_all2.php';
    else include 'inc/change_soil2.php';
    return;
}
require_once __DIR__ . '/lib/cellar_initialization.php';
// Для защищённого массового сбора добор выполняется после claim в его транзакции.
if (!isset($_GET['harvest_all2']) && !isset($_GET['cultivator_all2']) && !(isset($_GET['seat_all2']) && (isset($_GET['once']) || isset($_GET['select']) || (int)$ku['last_plant2'] !== 0)) && !(isset($_GET['new_polka2']) && isset($_GET['ok'])) && !(isset($_GET['clean_polks']) && isset($_GET['ok'])) && !(isset($_GET['seat2']) && isset($_GET['select'])) && (int)db_val('SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = ?', [(int)$ku['id']]) < 4) {
    cellar_initialize((int)$ku['id']);
}

if(isset($_GET['gos']))
{
if(isset($mc))
{
db_querll("UPDATE `kolhoz_user` SET `last_plant2` = '$gos[id_plant2]' WHERE `id` = '$ku[id]'");
header("Location:?mycellar");
exit;
}
else err_game("Для начала вступите в колхоз.");
}
if(isset($_GET['mycellar']) && $_GET['mycellar']=='sv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?mycellar"); exit;
}
if(isset($_GET['mycellar']) && $_GET['mycellar']=='rv')
{
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `sv` = '0' WHERE `id` = '$ku[id]'");
header("Location:?mycellar"); exit;
}
include_once 'inc/change_plant2.php';
include_once 'inc/change_soil2.php';
include_once 'inc/cultivator_all2.php';
include_once 'inc/cultivator2.php';
include_once 'inc/harvest_all2.php';
include_once 'inc/harvest2.php';
include_once 'inc/seat_all2.php';
include_once 'inc/seat2.php';
include_once 'inc/soil_all2.php';
include_once 'inc/soil2.php';
include_once 'inc/water_all2.php';
include_once 'inc/water2.php';
include_once 'inc/clean_polks.php';
include_once 'inc/new_polka2.php';
echo "<div class='event'><h1>Погреб</h1></div>";
if (isset($_SESSION['harvest2'])) {
    echo "<div class='feedback'>Банок отправлено на рынок: ".(int)$_SESSION['harvest2'].". <a href='?market'>Продать за рубины</a></div>";
    unset($_SESSION['harvest2']);
}
if(isset($_SESSION['cp']))
{
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Полки теперь свободны, но сначала протрите их</span></li></ul></div>";
unset($_SESSION['cp']);
}
echo "<div class='content'>";
echo "<div class='content block'>";
echo "<div><img width='16' height='16' src='images/icons/refresh.png' alt='o'> <a href='?mycellar&reflesh=".random_int(99999,99999999)."'>Обновить</a></div>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator2` = '0'"),0)!=0 && $ku['cultivator2']>0) {
    $cellarPageCultivateToken=action_token_issue((int)$ku['id'], 'cellar_cultivate_all');
    echo "<div><img width='16' height='16' src='images/icons/stop.png' alt='o'> <a href='?mycellar&cultivator_all2".csrf_q()."&once=$cellarPageCultivateToken'>Протереть всё</a></div>";
    unset($cellarPageCultivateToken);
}
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND `cultivator2` = '1'"),0)!=0 && $ku['seeder2']>0) {
    $cellarSeatToken=$ku['last_plant2'] != 0 ? '&once='.action_token_issue((int)$ku['id'], 'cellar_seat_all') : '';
    echo "<div><img width='16' height='16' src='images/icons/accept.png' alt='o'> <a href='?mycellar&seat_all2".csrf_q()."$cellarSeatToken'>Поставить всё</a></div>";
    unset($cellarSeatToken);
}
$cellarDisplayRecipes=catalog_display_rows('plant2');
$cellarReadyRows=db_all("SELECT DISTINCT `id_plant2` FROM `kolhoz_polka2` WHERE `id_user` = ? AND `time` <= ? AND `id_plant2` != '0'", [(int)$ku['id'],$time]);
$cellarHarvestReady=false;
foreach ($cellarReadyRows as $cellarReadyRow) {
    if (isset($cellarDisplayRecipes[(int)$cellarReadyRow['id_plant2']])) { $cellarHarvestReady=true; break; }
}
unset($cellarReadyRows,$cellarReadyRow);
if($cellarHarvestReady && $ku['harvester2']>0) {
    $cellarHarvestToken=action_token_issue((int)$ku['id'], 'cellar_harvest_all');
    echo "<div><img width='16' height='16' src='images/seller.png' alt='o'> <a href='?mycellar&harvest_all2".csrf_q()."&once=$cellarHarvestToken'>Всё на рынок</a></div>";
    unset($cellarHarvestToken);
}
if($ku['sv']==0)echo "<img width='16' height='16' src='images/icons/down.png' alt='o'> <a href='?mycellar=sv".csrf_q()."'>Свернуть</a><br>";
if($ku['sv']==1)echo "<img width='16' height='16' src='images/icons/up.png' alt='o'> <a href='?mycellar=rv".csrf_q()."'>Развернуть</a><br>";
echo "<ul>";
$cellarPageSingleSeatToken=action_token_issue((int)$ku['id'], 'cellar_seat_single');
$cellarPageSingleCultivateToken=action_token_issue((int)$ku['id'],'cellar_cultivate_single');
$cellarPageSingleHarvestToken=action_token_issue((int)$ku['id'],'cellar_harvest_single');
if($ku['sv']==1){
$q=db_querll("SELECT * FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]' LIMIT 1");
}else{
$q=db_querll("SELECT * FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]'");
}
while($post=db_fetch_array($q))
{
unset($plant2);
if ($post['id_plant2'] != 0) {
    $plant2 = $cellarDisplayRecipes[(int)$post['id_plant2']] ?? false;
    if (!$plant2) {
        echo "<li><img width='48' height='48' src='images/icons/polka.png' alt='o' class='portrait'><div><span class='title'>Неизвестная заготовка</span></div><div style='clear:both'></div></li>";
        continue;
    }
}
echo "<li>";

echo "<li><img width='48' height='48' src='".(isset($plant2) ? hsc(catalog_image('recipes', $plant2['id'])) : 'images/icons/polka.png')."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant2)?"<span class='title'>".($post['cultivator2']==1?"Чистая полка":"Пыльная полка")."</span>":"<span  class='title'>".hsc($plant2['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Будет готово через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
echo "</div>";
echo "<div>";
if(isset($plant2))
{
if($post['time']<=$time)
{
echo "<img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a href='?mycellar&harvest2=$post[id]".csrf_q()."&once=$cellarPageSingleHarvestToken'>На рынок</a>";
}
}
else
{
echo "<span>";
if($ku['last_plant2']!=0 && isset($cellarDisplayRecipes[(int)$ku['last_plant2']]))$lp=$cellarDisplayRecipes[(int)$ku['last_plant2']];
echo "".($post['cultivator2']==1?"<img width='16' height='16' src='images/icons/accept.png' alt='o'> ".(isset($lp)?"<a href='?mycellar&seat2=$post[id]&select=$lp[id]".csrf_q()."&once=$cellarPageSingleSeatToken'>Поставить <span>".hsc($lp['name'])."</span></a> <a href='?mycellar&seat2=$post[id]'><span></span></a>":"<a href='?mycellar&seat2=$post[id]'>Посадить</a>")."":"<img width='16' height='16' src='images/icons/stop.png' alt='o'> <a href='?mycellar&cultivator2=$post[id]".csrf_q()."&once=$cellarPageSingleCultivateToken'><span style='title'>Протереть</span></a>")."";
echo "</span>";
}
if(isset($plant2))unset($plant2);
echo "</div><div style='clear:both'></div></li>";
}
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]'"),0)<40)echo "<li><img width='48' height='48' src='images/icons/polka.png' alt='o' class='portrait'><div><span class='title'>Новая полка</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?mycellar&new_polka2'>Купить</a> за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>".cpf(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_polka2` WHERE `id_user` = '$ku[id]'"),0))."</span> рубинов</span></div><div style='clear:both'></div></li>";
if($ku['last_plant2']!=0 && isset($cellarDisplayRecipes[(int)$ku['last_plant2']]))$lp=$cellarDisplayRecipes[(int)$ku['last_plant2']];
echo " <li><img width='16' height='16' src='images/icons/cross.png' alt='o'> <a href='?mycellar&clean_polks'>Освободить полки</a></li>";
echo " <li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='?mycellar&change_plant2'>Последняя заготовка</a>: <span>".(isset($lp)?"".hsc($lp['name'])."":"отсутствует")."</span></li>";
echo "<li><img width='16' height='16' src='images/icons/recipe_book.png' alt='o'> <a href='?help=recipes'>Книга рецептов</a></li>";
if (!empty($mc['id'])) echo "<li class='pt'><img width='16' height='16' src='images/icons/heli4n.png' alt='o'> <a href='?collective=".$mc['id']."&hangar'>Вызвать вертолет</a></li>";
include_once 'inc/foot.php';
?>
