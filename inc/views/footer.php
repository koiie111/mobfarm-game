<?php
if (!isset($ku, $time)) return;
echo "</div>";
echo "</div>";

if(($ku['polosa'] ?? 0)==1){
$max = $level['rating'] ?? 0;
$tek = $kr ?? $ku['rating'];
require_once __DIR__.'/../lib/level_progress.php';
$forl = level_progress($tek,$max);
echo '<div style="border:1px solid #495E24;border-radius:6px;margin-top:2px;">';
echo '<div class="expline" style="width:'.$forl.'%;"></div>';
echo "</div>";
echo "</div>";
}
echo "<div class='content block'>";
require_once __DIR__.'/../lib/navigation.php';
$navigation = navigation_counts((int)$ku['id'], (int)$ku['level'], (int)$time, (int)$ku['status']);
echo "<img width='16' height='16' src='images/icons/plants.png' alt='o'> <a href='?myfarm'>Грядки</a> ". ($navigation['farm'] ? "<span class='title'>(".$navigation['farm'].")</span>" : null);

if($ku['level']>=30)echo "<div class='list'><img width='16' height='16' src='images/icons/pool.png' alt='o'> <a href='?f_myfarm'>Пруды</a> ".($navigation['ponds'] ? "<span class='title'>(".$navigation['ponds'].")</span>" : null)."</div>";

echo "<div class='list'><img width='16' height='16' src='images/icons/zagon.png' alt='o'> <a href='?mypetfarm'>Загоны</a> ".($navigation['pets']?"<span class='title'>({$navigation['pets']})</span>":null)."</div>";
if($ku['level']>=10)echo "<div class='list'><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='?mycellar'>Погреб</a> ".($navigation['cellar'] ? "<span class='title'>(".$navigation['cellar'].")</span>" : null)."</div>";
if($ku['level']>=20)echo "<div class='list'><img width='16' height='16' src='images/icons/tree.png' alt='o'> <a href='?mytreefarm'>Сад ".($navigation['trees']?"<span class='title'>({$navigation['trees']})</span>":null)."</a></div>";
echo '<div class="list"><img width="16" height="16" src="images/icons/warehouse.png" alt="o"> <a href="?warehouse">Амбар</a></div>';
echo '<div class="list"><img width="16" height="16" src="images/icons/cart.png" alt="o"> <a href="?shop">Магазин</a></div><div class="list"><img width="16" height="16" src="images/icons/center.png" alt="o"> <a href="?center">Город</a></div><br>';

echo'<div class="list"><img width="16" height="16" src="images/icons/trophy.png"> <a href="?gos">Госзаказ</a></div>';

if (($for24_theme ?? 0)==0)$for24_theme=NULL;
else $for24_theme = '<font color=#FFFF00><sup>+'.$for24_theme.'</sup></font>';
echo '<div class="list"><img width="16" height="16" src="images/icons/forum.png" alt="o"> <a href="?forum">Форум</a></div>
<div class="list"><img width="16" height="16" src="images/icons/chat.png" alt="o"> <a href="?chat">Чат</a>';
if (isset($ku['chat_read']) && $ku['chat_read'] == 0) {
    echo '<span class="title">(*)</span>';
}

{
}
echo '</div>';
echo "<br><div class='list'><img width='16' height='16' src='images/icons/mails.png' alt='o'> <a href='?mail'>Почта</a> ".($navigation['mail'] ? "<span class='title'>(".$navigation['mail'].")</span>" : null)."</div>";
echo "<div class='list'><img width='16' height='16' src='images/icons/favorite.png' alt='o'> <a href='?friends'>Друзья</a></div>";
echo "<div class='list'>";
echo '<img width="16" height="16" src="images/icons/profile.png" alt="o"> <a href="?user='.$ku['id'].'">Профиль</a></div>';

if(isset($mc))
{

echo'<div class="list"><img alt="" width="16" height="16" src="images/icons/guild.png"> <a href="?mycollective">Колхоз</a></div>';
echo "<div class='list'><img width='16' height='16' src='images/icons/selsovet.png' alt='o'> <a href='?collective=".$mc['id']."&selsovet'>Сельсовет <span class='title'>";
if(($ku['new_selsovet'] ?? 0)==0)
{
echo"(*)";
}
echo"</span></a></div>";

}
echo '</div></div>';
echo "</div>";
//нижняя панель (Деньги опыт и прочее)
echo "<small><font color='yellow'><div class='content block'>
<img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".($money_new ?? razdelen($ku['money']))."</span>
<img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".($rubies_new ?? razdelen($ku['rubies']))."</span>
<img width='16' height='16' src='images/icons/".(isset($dexp)?"doubleexp":"experience").".png' alt='o'> <span> ".($ku['level']<($bigl ?? 0) && isset($level['rating'], $kr)?"".rating($kr)." / ".rating($level['rating'])."":"".rating($ku['rating'])."")." </span>";
echo "".on_k($ku['id'])."";
echo " <span>$ku[level]</span> уровень</div></font></small>";
echo "<li class='pt'><div><center>Вы вошли как <a href='?user=$ku[id]'>".hsc($ku['nick'])."</a>. <img width='16' height='16' src='images/icons/cross.png' alt='o'><a href='?out'>Выйти</a>?</center></div></li>";
echo "<li class='pt'><div class='small'><center><a href='?rules'>Правила игры</a> | <a href='?support'>Техподдержка</a>  ".($ku['status']==1 || $ku['status']==3?" | <a class='epic blok' href='?tikets'>Тикеты".($navigation['tickets']!=0?" (+".$navigation['tickets'].")":null)."</a>":null)." | <a href='?settings'>Настройки</a></center></div></li>";
echo "<div class='small'><center>".($ku['dostup']==1?"<a href='?admin'>Админка</a>":null)."</center></div>";
echo "<div class='small'><center>";
if($ku['status']>0)echo "<a class='epic blok' href='?jalob'>Жалобы <span class='title'>(".$navigation['reviewed']."/<font color='red'>+".$navigation['pending']."</font>)</span></a>";
echo "</center></div>";

include_once 'inc/next_level_collective.php';

$_SESSION['foot_sys'] ??= 0;
if($_SESSION['foot_sys']>=25){
include_once 'inc/station_act.php';
include_once 'inc/count_cash.php';
// Прудовые поля f_* отсутствовали в расчёте рейтинга. Сохраняем прежнюю сумму.
$count = $ku['flowerbed']+$ku['cultivator']+$ku['cultivator_sh']+$ku['cultivator2']+$ku['irregate']+$ku['irregate_sh']+$ku['soiler']+$ku['soiler_sh']+$ku['conveyor2']+$ku['conveyor']+$ku['seeder']+$ku['seeder_sh']+$ku['seeder2']+$ku['fooder2']+$ku['fooder']+$ku['harvester2']+$ku['harvester']+$ku['harvester_sh'];
db_querll('UPDATE `kolhoz_user` SET `tehnika`="'.$count.'" WHERE `id`="'.$ku['id'].'"');
db_querll('UPDATE `kolhoz_user` SET `count_cp`="0" WHERE `time_cp`<"'.$time.'"');
include_once 'inc/dostig2.php';
$_SESSION['foot_sys']=1;
}
$_SESSION['foot_sys']++;

if($ku['time_start']==0 || $ku['time_start']==NULL)db_querll("UPDATE `kolhoz_user` SET `time_start` = '$time' WHERE `id` = '$ku[id]'");

echo "</div></div></div>";

echo "</div><br/>";
echo '<div style="text-align:center;">';
echo "</div>";
echo '<div style="text-align:center;" class="pt small minor">';
echo "© 2015 Онлайн-игра <span>Удивительный Колхоз</span><br/>";
echo '<div>';
echo '<a class="goldsmall" href="http://vk.com/" class="gold">Контакты</a><br/>';
echo'<div style="text-align:center;">'.($set['ur2'] ?? '').'';
list($msec,$sec)=explode(chr(32),microtime());
echo '<div style="text-align:center;">'.date('d.m.y | H:i:s').'</li>'."\n";
if (is_admin($ku) && getenv('DEBUG_SQL') === '1' && function_exists('db_query_stats')) {
    $sqlStats = db_query_stats();
    echo '<details class="pt small"><summary>SQL: '.(int)$sqlStats['number'].' запросов, '.number_format((float)$sqlStats['time'] * 1000, 2, '.', '').' мс</summary>';
    foreach ($sqlStats['log'] as $sqlTiming) echo '<div>'.hsc($sqlTiming).'</div>';
    echo '</details>';
}
echo '</div>';
