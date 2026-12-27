<?php 
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once __DIR__.'/../lib/action_token.php';
echo "<title>Погреб</title>\n";
// Проверяем действия до запросов к таблицам шахты.
if (isset($_GET['gos']) || isset($_GET['bomb']) || isset($_GET['bomb_all'])
    || isset($_GET['magnet']) || isset($_GET['magnet_all']) || isset($_GET['hat_work_all'])
    || (isset($_GET['select']) && (isset($_GET['hat_work']) || isset($_GET['change_mine'])))
    || (isset($_GET['ok']) && (isset($_GET['new_mine']) || isset($_GET['clean_mine'])))) {
    csrf_check();
}
$mineActionKeys=['gos','bomb','bomb_all','magnet','magnet_all','hat_work','hat_work_all','change_mine','clean_mine','new_mine'];
$mineActions=0;
foreach ($mineActionKeys as $mineActionKey) if (isset($_GET[$mineActionKey])) $mineActions++;
if ($mineActions>1) { csrf_check(); http_response_code(400); exit; }
flash_render($_SESSION, 'mine_work_shortage', 'no_money_exact');
if ($ku['level'] >= '9')
{
// Без доступных ресурсов покупка места не должна списывать средства.
if ((int)db_val('SELECT COUNT(*) FROM kolhoz_quarry') === 0) {
    echo '<div class="event"><h1>Шахты</h1></div><div class="content block">Нет доступных ресурсов для добычи. Попробуйте позже.</div>';
    include_once 'inc/foot.php';
    exit;
}
if (isset($_GET['gos'])) {
    $orderId=(int)($gos['id_plant2'] ?? 0);
    if (!isset($mc)) err_game('Для начала вступите в колхоз.');
    elseif ($orderId<=0 || !db_row('SELECT `id` FROM `kolhoz_quarry` WHERE `id` = ? AND `level` <= ?',[$orderId,(int)$ku['level']])) err_game('В текущем госзаказе нет сырья шахты.');
    else {
        db_exec('UPDATE `kolhoz_user` SET `last_mine` = ? WHERE `id` = ?',[$orderId,(int)$ku['id']]);
        header('Location:?mymine'); exit;
    }
}
include_once 'inc/mine/change_mine.php';
include_once 'inc/mine/bomb_all.php';
include_once 'inc/mine/bomb.php';
include_once 'inc/mine/magnet_all.php';
include_once 'inc/mine/magnet.php';
include_once 'inc/mine/hat_work_all.php';
include_once 'inc/mine/hat_work.php';
include_once 'inc/mine/clean_mine.php';
include_once 'inc/mine/new_mine.php';
echo "<div class='event'><h1>Шахты <a href='?mymine&reflesh=".random_int(99999,99999999)."'><img width='16' height='16' src='images/icons/refresh.png' alt='o'></a> </h1></div>";
if(isset($_SESSION['cp']))
{
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Шахты теперь свободны</span></li></ul></div>";
unset($_SESSION['cp']);
}
echo "<div class='content'>";
echo "<div class='blockings'>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]' AND (`time` < '$time' OR `time` = '$time') AND `id_plant2` != '0'"),0)!=0 && $ku['magnet']>0)echo "<div><img width='16' height='16' src='images/icons/magnet.png' alt='o'> <a href='?mymine&magnet_all&once=".action_token_issue((int)$ku['id'], 'mine_magnet_all').csrf_q()."'>Собрать все</a></div>";
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND (`time` = '$time' OR `time` < '$time') AND `bomb` = '0'"),0)!=0 && $ku['bomber']>0) echo "<div><img width='16' height='16' src='images/icons/bomb.png' alt='o'> <a href='?mymine&bomb_all&once=".action_token_issue((int)$ku['id'], 'mine_bomb_all').csrf_q()."'>Взорвать все</a></div>";
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND `bomb` = '1'"),0)!=0 && $ku['mine']>0)echo "<div><img width='16' height='16' src='images/icons/mine.png' alt='o'> <a href='?mymine&hat_work_all&once=".action_token_issue((int)$ku['id'], 'mine_work_all_'.(int)$ku['last_mine']).csrf_q()."'>Добыть все</a></div>";
echo "<ul>";

////ГРЯДКИ


$mineBombToken=action_token_issue((int)$ku['id'],'mine_bomb_single');
$mineWorkToken=action_token_issue((int)$ku['id'],'mine_work_single');
$mineMagnetToken=action_token_issue((int)$ku['id'],'mine_magnet_single');
$lp=(int)($ku['last_mine'] ?? 0)>0 ? db_row('SELECT `id`,`name` FROM `kolhoz_quarry` WHERE `id` = ?',[(int)$ku['last_mine']]) : null;
$q=db_run('SELECT m.*, q.id AS quarry_id, q.name AS quarry_name FROM kolhoz_mine m
    LEFT JOIN kolhoz_quarry q ON q.id = m.id_plant2 AND m.id_plant2 != 0
    WHERE m.id_user = ?', [(int)$ku['id']]);
while($post=db_fetch_array($q))
{
echo "<li>";
$plant2 = $post['quarry_id'] === null ? null : ['id'=>$post['quarry_id'], 'name'=>$post['quarry_name']];

echo "<li><img width='48' height='48' src='".(!isset($plant2)?"".($post['bomb']==1?"images/icons/mine2.png":"images/icons/mine1.png")."":"images/mine/$plant2[id].png")."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant2)?"<span class='title'>".($post['bomb']==1?"Шахта свободна..":"Есть преграда")."</span>":"<span  class='title'>".hsc($plant2['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Идет добыча... окончание через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
echo "</div>";
echo "<div>";
if(isset($plant2))
{
if($post['time']<=$time)
{
echo "<img width='16' height='16' src='images/icons/magnet.png' alt='o'> <a href='?mymine&magnet=$post[id]&once=$mineMagnetToken".csrf_q()."'>Собрать</a>";
}
}
else
{
echo "<span>";

echo "".($post['bomb']==1?"<img width='16' height='16' src='images/icons/mine.png' alt='o'> ".(isset($lp)?"<a href='?mymine&hat_work=$post[id]&select=$lp[id]&once=$mineWorkToken".csrf_q()."'>Добыча <span>".hsc($lp['name'])."</span></a> <a href='?mymine&hat_work=$post[id]'><span></span></a>":"<a href='?mymine&hat_work=$post[id]'>Добыть</a>")."":"<img width='16' height='16' src='images/icons/bomb.png' alt='o'> <a href='?mymine&bomb=$post[id]&once=$mineBombToken".csrf_q()."'><span style='title'>Взорвать</span></a>")."";
echo "</span>";
}
if(isset($plant2))unset($plant2);
echo "</div><div style='clear:both'></div></li>";
}
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]'"),0)<100)echo "<li><img width='48' height='48' src='images/icons/mine1.png' alt='o' class='portrait'><div><span class='title'>Новая шахта</span></div><div><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?mymine&new_mine'>Купить</a> за <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>".cpg(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]'"),0))."</span> рубинов</span></div><div style='clear:both'></div></li>";


if(isset($mc))echo "<li class='pt'><img width='16' height='16' src='images/icons/heli4n.png' alt='o'> <a href='?collective=$mc[id]&hangar&arend=$mc[id]&page=$mc[id]'>Вызвать вертолет</a></li>";
echo "</ul>";
echo "</div>";
}
else
{
echo "<div class='event'><h1>Ваш уровень слишком низкий! (минимум 10)</h1></div>";
}

include_once 'inc/foot.php';
?>