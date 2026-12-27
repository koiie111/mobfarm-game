<?php
if (!isset($ku, $ank, $au) || !is_array($ku) || !is_array($ank) || !is_array($au)
    || !isset($ku['id'], $ank['id'], $au['id'], $au['pol'], $au['nick'])
    || (string)$ank['id'] !== (string)$au['id']) {
    http_response_code(404);
    echo '<div class="content">Профиль недоступен.</div>';
    return;
}
require_once __DIR__ . '/lib/profile_collective.php';
if(isset($_GET['history']))include_once 'inc/history.php';
if(isset($_GET['bonus']))include_once 'inc/bonus.php';
if(isset($_GET['farm']))include_once 'inc/farm.php';
if(isset($_GET['texnika']))include_once 'inc/texnika.php';
if(isset($_GET['heli']))include_once 'inc/heli.php';
if(isset($_GET['workes']))include_once 'inc/sadovn.php';
elseif(isset($_GET['bans']) && ($ank['id']==$ku['id'] || $ku['status']>0))include_once 'inc/bans.php';

[$uctu, $uct] = profile_collective((int)$ank['id']);
if ($uctu !== null && $uct !== null)
{
if($au['pol']==1)$uctu['status_name']='колхозник';else $uctu['status_name']='колхозница';
if($uctu['status']==1)$uctu['status_name']='председатель';
elseif($uctu['status']==2)$uctu['status_name']='зампред';
elseif($uctu['status']==3)$uctu['status_name']='агроном';
elseif($uctu['status']==4)$uctu['status_name']=($au['pol']==1?'бригадир':'хозяйка');
elseif($uctu['status']==5)$uctu['status_name']='староста';
elseif($uctu['status']==6)$uctu['status_name']=($au['pol']==1?'механизатор':'товаровед');
}

if(isset($_GET['izg']) && ($ku['id']==1 || $ku['status']==3 || $ku['status']==1) && $ku['id']!=$ank['id'])
{
if(isset($_POST['msg']))
{
if(strlen2($_POST['msg'])<1)err_game("Введите причину");
else
{
db_query("INSERT INTO `kolhoz_ban` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `msg` = ?, `izg` = '1'", [(string)$_POST['msg']]);
header("Location:?user=$ank[id]");
exit;
}
}
echo "<div class='event'><h1>".hsc($au['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<form method='post'>".csrf_field()."";
echo "Причина:<br />\n";
echo "<textarea name=\"msg\"></textarea><br />\n";
echo "<input type='submit' value='Забанить' />\n";
echo "</form>\n";
echo "</div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['ban']) && ($ku['id']==1 || $ku['status']>0) && $ku['id']!=$ank['id'])
{
if(isset($_POST['msg']))
{
$timeban=$time;
if ($_POST['time']=='min')$timeban+=intval($_POST['timec'])*60;
if ($_POST['time']=='chas')$timeban+=intval($_POST['timec'])*60*60;
if ($_POST['time']=='sut')$timeban+=intval($_POST['timec'])*60*60*24;
if ($_POST['time']=='mes')$timeban+=intval($_POST['timec'])*60*60*24*30;
if ($timeban<$time)err_game('Ошибка времени бана');
elseif(strlen2($_POST['msg'])<1)err_game("Введите причину");
else
{
db_query("INSERT INTO `kolhoz_ban` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `msg` = ?, `izg` = '0', `time` = '$timeban'", [(string)$_POST['msg']]);
header("Location:?user=$ank[id]");
exit;
}
}
echo "<div class='event'><h1>".hsc($au['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<form method='post'>".csrf_field()."";
echo "Причина:<br />\n";
echo "<textarea name=\"msg\"></textarea><br />\n";
echo "Время бана:<br />\n";
echo "<input type='text' name='timec' title='Время бана' value='1' maxlength='11' size='3' />\n";
echo "<select name=\"time\">\n";
echo "<option value='min'>Минуты</option>\n";
echo "<option value='chas'>Часы</option>\n";
echo "<option value='sut'>Сутки</option>\n";
echo "<option value='mes'>Месяцы</option>\n";
echo "</select><br />\n";
echo "<input type='submit' value='Забанить' />\n";
echo "</form>";
echo "</div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['inct']) && isset($mc, $mcu) && $mcu['status']<=3 && !isset($uctu) && $ank['level']>=10)
{
csrf_check();
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_invite` WHERE `id_user` = '$ank[id]'"),0)!=0)err_game("Этому фермеру уже выслано приглашение.");
elseif($mc['users']==$mc['users_max'])err_game("В колхозе нет свободных мест!");
else
{
db_query("INSERT INTO `kolhoz_collective_invite` SET `id_user` = '$ank[id]', `id_collective` = '$mc[id]', `id_who` = '$ku[id]', `time` = '$time'");
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Приглашение выслано.</span></li></ul></div>";
}
}
if(isset($_GET['status_ct'], $mc, $mcu, $uct, $uctu) && $mcu['status']<=3 && $ank['id']!=$ku['id'] && $uctu['status']>$mcu['status'] && $uct['id']==$mc['id'])
{
if($_GET['status_ct']!=NULL && ($_GET['status_ct']==0 || $_GET['status_ct']==1 && $mcu['status']==1 || $_GET['status_ct']==2 || $_GET['status_ct']==3 || $_GET['status_ct']==4 || $_GET['status_ct']==5 || $_GET['status_ct']==6 || $_GET['status_ct']==7))
{
$status_ct=intval($_GET['status_ct']);
if($status_ct>1 && $status_ct<=7 && $status_ct>$mcu['status'])
{
csrf_check();
db_query("UPDATE `kolhoz_collective_user` SET `status` = '$status_ct' WHERE `id` = '$uctu[id]'");
if($status_ct<$uctu['status'])db_query("INSERT INTO `kolhoz_collective_history` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `id_collective` = '$uct[id]', `time` = '$time', `type` = 'st_up', `dei` = 'who', `status` = '$status_ct'");
else db_query("INSERT INTO `kolhoz_collective_history` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `id_collective` = '$uct[id]', `time` = '$time', `type` = 'st_down', `dei` = 'who', `status` = '$status_ct'");
header("Location:?user=$ank[id]"); exit;
}
elseif($status_ct==1 && $mcu['status']==1)
{
if(isset($_GET['ok']))
{
csrf_check();
db_query("UPDATE `kolhoz_collective_user` SET `status` = '1' WHERE `id` = '$uctu[id]'");
db_query("UPDATE `kolhoz_collective_user` SET `status` = '2' WHERE `id` = '$mcu[id]'");
db_query("INSERT INTO `kolhoz_collective_history` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `id_collective` = '$uct[id]', `time` = '$time', `type` = 'st_up', `dei` = 'who', `status` = '1'");
db_query("INSERT INTO `kolhoz_collective_history` SET `id_user` = '$ku[id]', `id_who` = '$ku[id]', `id_collective` = '$uct[id]', `time` = '$time', `type` = 'st_down', `dei` = 'who', `status` = '2'");
header("Location:?user=$ank[id]"); exit;
}
podtv("?user=$ank[id]&status_ct=1&ok".csrf_q(),"?user=$ank[id]&status_ct");
include_once 'inc/foot.php';
}
elseif($status_ct==0 && $mcu['status']<=3 && isset($mc))
{
if(isset($_GET['ok']))
{
csrf_check();
db_query("DELETE FROM `kolhoz_collective_user` WHERE `id` = '$uctu[id]'");
db_query("INSERT INTO `kolhoz_collective_history` SET `id_user` = '$ank[id]', `id_who` = '$ku[id]', `id_collective` = '$uct[id]', `time` = '$time', `type` = 'out', `dei` = 'who'");
db_query("UPDATE `kolhoz_user` SET `time_shmel` = '0', `time_yastreb` = '0', `time_drakon` = '0' WHERE `id` = '$ank[id]'");
header("Location:?user=$ank[id]"); exit;
}
podtv("?user=$ank[id]&status_ct=0&ok".csrf_q(),"?user=$ank[id]&status_ct");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1>".hsc($au['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
$array_status=array('председатель/' => '1', 'зампред/' => '2', 'агроном/' => '3', 'бригадир/хозяйка' => '4', 'староста/' => '5', 'механизатор/товаровед' => '6', 'колхозник/колхозница' => '7', 'исключить/' => '0');
echo "<ul>";
foreach($array_status AS $key => $value)
{
$sname=explode('/',$key);
if($sname[1]==NULL)$sname[1]=$sname[0];
if($value==0)$img='cross';elseif($value==1)$img='crown';elseif($value==$uctu['status'])$img='arrow';elseif($value>$uctu['status'])$img='down';elseif($value<$uctu['status'])$img='up';
echo "<li><img src='images/icons/".$img.".png'> ";
echo ($value>$mcu['status'] && $mcu['status']!=$value || $mcu['status']==1 && $value==1 || $value==0?"<a href='?user=$ank[id]&status_ct=$value".csrf_q()."'>":null)."".($au['pol']==1?$sname[0]:$sname[1])."".($value>$mcu['status'] && $mcu['status']!=$value || $mcu['status']==1 && $value==1 || $value==0?"</a>":null)."</li>";
}
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
}
if(isset($_GET['status']) && is_admin($ku) && $ank['id']!=$ku['id'])
{
if($_GET['status']!=NULL && ($_GET['status']==0 || $_GET['status']==1 || $_GET['status']==2 || $_GET['status']==3 || $_GET['status']==4))
{
csrf_check();
db_query("UPDATE `kolhoz_user` SET `status` = ? WHERE `id` = '$ank[id]'", [intval($_GET['status'])]);
session_regenerate_id(true);
header("Location:?user=$ank[id]"); exit;
}
echo "<div class='event'><h1>".hsc($au['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<li><img src='images/icons/".($ank['status']==3?"arrow.png":"up.png")."'> ".($ank['status']!=3?"<a href='?user=$ank[id]&status=3".csrf_q()."'>":null)."Админ".($ank['status']==3?"</a>":null)."</li>";
echo "<li><img src='images/icons/".($ank['status']==2?"arrow.png":"".($ank['status']>2?"down.png":"up.png")."")."'> ".($ank['status']!=2?"<a href='?user=$ank[id]&status=2".csrf_q()."'>":null)."Модер".($ank['status']==2?"</a>":null)."</li>";
echo "<li><img src='images/icons/".($ank['status']==1?"arrow.png":"".($ank['status']>1?"down.png":"up.png")."")."'> ".($ank['status']!=1?"<a href='?user=$ank[id]&status=1".csrf_q()."'>":null)."Тех. По".($ank['status']==1?"</a>":null)."</li>";
echo "<li><img src='images/icons/".($ank['status']==0?"arrow.png":"".($ank['status']>0?"down.png":"up.png")."")."'> ".($ank['status']!=0?"<a href='?user=$ank[id]&status=0".csrf_q()."'>":null)."Игрок".($ank['status']!=0?"</a>":null)."</li>";
echo "</div>";
include_once 'inc/foot.php';
}
if(isset($_GET['adm']) && is_admin($ku) && $ank['id']!=$ku['id'])
{
if(isset($_GET['adm']) && in_array((string)$_GET['adm'], ['0', '1'], true))
{
csrf_check();
db_query("UPDATE `kolhoz_user` SET `dostup` = ? WHERE `id` = '$ank[id]'", [intval($_GET['adm'])]);
session_regenerate_id(true);
header("Location:?user=$ank[id]"); exit;
}
echo "<div class='event'><h1>".hsc($au['nick']).", $ank[level] ур.</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<li><img src='images/icons/".($ank['dostup']==1?"arrow.png":"up.png")."'> ".($ank['dostup']!=1?"<a href='?user=$ank[id]&adm=1".csrf_q()."'>":null)."Доступ открыт".($ank['dostup']==1?"</a>":null)."</li>";
echo "<li><img src='images/icons/".($ank['dostup']==0?"arrow.png":"".($ank['dostup']>0?"down.png":"up.png")."")."'> ".($ank['dostup']!=0?"<a href='?user=$ank[id]&adm=0".csrf_q()."'>":null)."Доступ закрыт".($ank['dostup']!=0?"</a>":null)."</li>";
echo "</div>";
include_once 'inc/foot.php';
}
$t=time()-600;
if($ank['id']!=$ku['id'])
echo "<div class='event'><h1>".hsc($au['nick']).", $ank[level] ур.</h1></div>";



echo '<div class="content"><div class="content block">';
if($ank['garden_time']>$time)echo" <img width='16' height='16' alt='' src='images/icons/gardener".$ank['gardener'].".png'>";echo "<a class='epic' href='?user=$ank[id]&texnika'>Техника</a><span class='minor'>: <span class='title'><span>$ank[tehnika]</span></span>";
if($ank['garden_time']>$time)echo ", <a class='epic' href='?user=$ank[id]&workes'>Работники</a><span class='minor'>:";
if($ank['garden_time']>$time)echo" <img width='16' height='16' alt='' src='images/icons/gardener".$ank['gardener'].".png'>";
if(($ank['time_vetruk'] ?? 0)>$time || $ank['scarecrow_time']>$time || $ank['time_shmel']>$time || $ank['time_yastreb']>$time || $ank['time_drakon']>$time || $ank['hydropinics_time']>$time)echo ", <a class='epic' href='?user=$ank[id]&heli'> Вертолеты</a>:";
if($ank['time_shmel']>$time)echo " <img width='16' height='16' alt='o' src='images/icons/heli1n.png'>";
if($ank['time_yastreb']>$time)echo "<img width='16' height='16' alt='o' src='images/icons/heli2n.png'>";
if($ank['time_drakon']>$time)echo "<img width='16' height='16' alt='o' src='images/icons/heli3n.png'>";
if(($ank['time_vetruk'] ?? 0)>$time || $ank['scarecrow_time']>$time || $ank['time_shmel']>$time || $ank['time_yastreb']>$time || $ank['time_drakon']>$time || $ank['hydropinics_time']>$time)echo ", <a class='epic' href='?user=$ank[id]&bonus'> Бонусы</a>:";
if($ank['scarecrow_time']>$time)echo " <img width='16' height='16' src='images/icons/pugalo.png' alt='o'>";
if($ank['vetriak_time']>$time)echo " <img width='16' height='16' src='images/vetryak.png' alt='o'>";
if($ank['hydropinics_time']>$time)echo " <img width='16' height='16' src='images/icons/hydropinics.png' alt='o'>$ank[hydropinics_type]%"; 

if(isset($uct, $uctu))
{
echo ", Колхоз: <a href='?collective=$uct[id]'><span>".hsc($uct['name'])."</span></a> (".(isset($mc, $mcu) && $mcu['status']<=3 && $ank['id']!=$ku['id'] && $uctu['status']>$mcu['status'] && $uct['id']==$mc['id']?"<a href='?user=$ank[id]&status_ct'>":null)."<span><span>$uctu[status_name]</span></span>".(isset($mc, $mcu) && $mcu['status']<=3 && $ank['id']!=$ku['id'] && $uctu['status']>$mcu['status'] && $uct['id']==$mc['id']?"</a>":null).")</span>";
}
echo "</div><div class='block'><li class='minor'>".($ku['id']==$ank['id']?"<a href='?anketa'>":"<span>")."О себе".($ku['id']==$ank['id']?"</a>":"</span>").": <span>".($ank['name']==NULL?'-':hsc($ank['name']))."</span>, <span>".($ank['city']==NULL?'-':hsc($ank['city']))."</span>, <span>".($ank['date']==NULL?'-':hsc($ank['date']))."</span>, <span>".($ank['contacts']==NULL?'-':hsc($ank['contacts']))."</span></div></li>";  
echo '</ul>';
echo"</div>";
echo"<div class='content block'>";
if($au['plat_rol_time']>time()){
echo '<li><span class="title">Статус пользователя: '.plat_rol_name($au['id']).'</span></li>'."\n";
}
if($ank['id']==$ku['id'])
echo "";
if (isset($au['id']) && file_exists('images/avatars/'.$au['id'].'.png'))
{
$avatarVersion=hash_file('sha256', 'images/avatars/'.$au['id'].'.png');
echo "<a href='images/avatars/$au[id].png?v=$avatarVersion' target='_blank'><img width='45%' src='images/avatars/$au[id].png?v=$avatarVersion'></a>";
}
else
{
if($au['pol']==0){echo "<img src='images/ava-f.png'>";}


if($au['pol']==1){echo "<img src='images/ava-m.png'>";}



}
echo "</a>";
echo "</div></div></div>";
if($ank['id']==1 || $ank['id']==59 || $ank['id']==2){
echo "<div class='block'>";
echo "<font color='tomato'><b>Создатель Kolhoz.ml</b></font>";
echo "</div>";
}
if($ank['id']==1){
echo "<div class='block'>";
echo "<font color='orange'><b>Главный Администратор</b></font>";
echo "</div>";
}
if($ank['id']==59){
echo "<div class='block'>";
echo "<font color='orange'><b>Системный Администратор</b></font>";
echo "</div>";
}
if($ank['id']==2){
echo "<div class='block'>";
echo "<font color='orange'><b>Системный Бот (Бот Умник)</b></font>";
echo "</div>";
}
if($ank['id']==131){
echo "<div class='block'>";
echo "<font color='00FF00'><b>Лучшая техподдержка</b></font>";
echo "</div>";
}
echo "<div class='content block'>";
if($ank['id']==$ku['id'])
echo "<li><img width='16' height='16' src='images/icons/search.png' alt='o'> <a href='?AvatarUpload'>Сменить фото</a></li><br>";

if(isset($_GET['friend'])){csrf_check();if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"),0)==0){if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"),0)!=0)db_query("DELETE FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"); db_query("INSERT INTO `kolhoz_friends` SET `id_user` = '$ku[id]', `id_ank` = '$ank[id]'");}
else db_query("DELETE FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"); error_log(db_error()); }elseif(isset($_GET['blacklist'])) {csrf_check();if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"),0)==0){if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"),0)!=0)db_query("DELETE FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"); db_query("INSERT INTO `kolhoz_blacklist` SET `id_user` = '$ku[id]', `id_ank` = '$ank[id]'");}
else db_query("DELETE FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = '$ank[id]'"); error_log(db_error()); }
if($ank['id']!=$ku['id'])
echo "<li><img width='16' height='16' src='images/icons/plants.png' alt='o'> <a href='?user=$ank[id]&farm'>Посмотреть ферму</a></li><br>";
if($ank['id']!=$ku['id'])
{
echo "<div class='ptm'>";
echo "<img width='16' height='16' src='images/icons/pencil.png' alt='o'> <a href='?mail&new_msg=$ank[id]'>Написать</a>";
echo "</div>";
echo "<div><img width='16' height='16' src='images/icons/gift.png' alt='o'> <a href='?presents=$ank[id]&do'>Подарить</a></br>";
}


echo "</br>";
$ban=db_fetch_array(db_query("SELECT * FROM `kolhoz_ban` WHERE `id_user` = '$ank[id]' AND (`time` > '$time' OR `izg` = '1') ORDER BY `id` DESC LIMIT 1"));
if($ban)
{
$us_ban=db_row('SELECT `id`,`nick`,`date_last`,`color_nick`,`plat_rol_time`,`plat_rol`,`status`,`pol`,`level`,`iconka` FROM `kolhoz_user` WHERE `id` = ?', [(int)$ban['id_who']]);
echo "
<li class='major'><span>".($ban['izg']==1?'Изгнание':"Обет молчания до ".vremja($ban['time']))."</span>, выдал".($us_ban && $us_ban['pol']==0?'a':null)." <span>";
if ($us_ban) {
echo on_k($us_ban['id'], $us_ban);
echo "<a href='?user=$us_ban[id]'> ".nc($us_ban['id'], $us_ban)."</a>";
} else echo 'Удалённый модератор';
echo "</span><span>, (".output_text($ban['msg']).")</span></li></div>";
}

echo"".($ank['id']==59?"<font color='#ff8800'> Кодер Данного Проекта(По вопросам в лс)</font>":null)."";
if(isset($uct, $uctu))
{
echo "<ul class='minor pt'>\n
<li>Опыт в колхозе: <span><img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>".rating($uctu['rating'])."</span> <span class='minor'>(<span>$uctu[rating]</span>)</span></span></li>\n
<li>Опыт за неделю: <span><img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>".rating($uctu['rating_week'])."</span> <span class='minor'>(<span>$uctu[rating_week]</span>)</span></span></li>\n
</ul>\n
<ul class='minor'>\n
<li>Вклад рубинов: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$uctu[rubies]</span></span></li>\n
<li>Вклад монет: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$uctu[money]</span></span></li>\n
</ul>\n";
}
if($ank['status']>0 || $ank['status']==0 && $ku['status']==3)echo "<ul class='pt'><li class='minor'>Роль: ".($ank['status']==0?"Игрок":"<span class='nick".($ank['status']==1?"Supporter":null)."".($ank['status']==4?"Jurnalist":null)."".($ank['status']==2?"Moderator":null)."".($ank['status']==3?"Admin":null)."'>".($ank['status']==1?"Техподдержка":null)."".($ank['status']==2?"Модератор":null)."".($ank['status']==3?"Администратор":null)."".($ank['status']==4?"Журналист":null)."</span>")." ".(is_admin($ku) && $ank['id']!=$ku['id']?"<a href='?user=$ank[id]&status'>[Редактировать]</a>":null)."</li></ul>";

echo"<span class='minor'>";
echo "<li>Опыт личный: <span><img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>".rating($ank['rating'])."</span> <span class='minor'>(<span>".hsc(wallet_decimal_string((string)$ank['rating']))."</span>)</span></span></li>";
echo "<li>Уровень: <span class='title'>$ank[level]</span></li>";
echo "<li>Игровое время: <span class='title'>".time_left($ank['time'])."</span></li>";
echo "</li>";
$t=time()-600;
echo "<li>Статус: ";
echo "".on_k($ank['id'])."";
echo " <span>".($au['date_last']<=$t?"<font color='red'>Оффлайн</font>":"<font color='green'>Онлайн</font>")."</span></li>";
if($au['date_last']<=$t)echo "<li>Последний вход: ".vremja($au['date_last'])."</li>";
echo "<li>Дата регистрации: <span>".vremja($ank['time_start'])."</span> (id:<span>$ank[id]</span>)</li>";
if($ank['tel']==0)
if($ank['tel']==1)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/1.png'><br>";
}
if($ank['tel']==2)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/2.png'><br>";
}
if($ank['tel']==3)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/3.png'><br>";
}
if($ank['tel']==4)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/4.png'><br>";
}
if($ank['tel']==5)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/5.png'><br>";
}
if($ank['tel']==6)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/6.png'><br>";
}
if($ank['tel']==7)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/7.png'><br>";
}
if($ank['tel']==8)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/8.png'><br>";
}
if($ank['tel']==9)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/9.png'><br>";
}
if($ank['tel']==10)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/10.png'><br>";
}
if($ank['tel']==11)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/11.png'><br>";
}
if($ank['tel']==12)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/12.png'><br>";
}
if($ank['tel']==13)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/13.png'><br>";
}
if($ank['tel']==14)
{
echo "<br>Телефон: <img width='80' height='80' alt='Телефон' src='images/tel/14.png'><br>";
}
if($ank['brak']!=NULL){
$brak = db_row('SELECT `id`,`nick`,`date_last`,`color_nick`,`plat_rol_time`,`plat_rol`,`status`,`pol`,`level`,`iconka` FROM `kolhoz_user` WHERE `nick` = ?', [(string)$ank['brak']]);
if ($ank['pol']==1) echo "Женат на: "; else echo "Замужем за: ";
if ($brak) { echo''.on_k($brak["id"], $brak).''; echo'<span> <a href="?user='.$brak["id"].'">'.nc($brak["id"], $brak).'</a> </span></li>'; }
else echo 'Удалённый игрок'; }
$day='';
if($ank['expdouble']=='Mon')$day='понедельник';
if($ank['expdouble']=='Tue')$day='вторник';
if($ank['expdouble']=='Wed')$day='среда';
if($ank['expdouble']=='Thu')$day='четверг';
if($ank['expdouble']=='Fri')$day='пятница';
if($ank['expdouble']=='Sat')$day='суббота';
if($ank['expdouble']=='Sun')$day='воскресенье';
echo "<li>Двойной опыт: <span class='title'>$day</span></li>";
echo "<br>";
$ank_mon = razdelen($ank['money']);
$ank_rub = razdelen($ank['rubies']);
if($ku['status']==1 || $ku['status']==2 || $ku['status']==3)echo "<li><span><img width='16' height='16' src='images/icons/money.png' alt='o'> $ank_mon <img width='16' height='16' src='images/icons/ruby.png' alt='o'> $ank_rub </span></li>";
if($ku['status']>0)echo "<li>Ip: <span class='title'>$ank[ip]</span></li>";
if(is_admin($ku))echo "<li>Доступ: ".($ank['dostup']==0?"<font color='red'>Закрыт</font>":"<span class='nick".($ank['dostup']==1?"Supporter":null)."'>".($ank['dostup']==1?"<font color='green'>Открыт</font>":null)."</span>")." ".($ank['dostup']==0?"".(is_admin($ku) && $ank['id']!=$ku['id']?"[<a href='?user=$ank[id]&adm'><font color='green'>Открыть</font></a>]":null)."":"<span class='nick".($ank['dostup']==1?"Supporter":null)."'>".($ank['dostup']==1?"".(is_admin($ku) && $ank['id']!=$ku['id']?"[<a href='?user=$ank[id]&adm'><font color='red'>Закрыть</font></a>]":null)."":null)."</span>")."";

if(is_admin($ku)){echo '<li>[<a href="?admin_mod='.$ank['id'].'">Admin Mod</a>]<li><br>'."\n";}



if (isset($post['level'])) {
if ($post['level']>=1 && $post['level']<=1){echo " <img src='images/medal/004.png' alt='!'/> ";}
if ($post['level']>=15 && $post['level']<=20){echo " <img src='images/medal/005.png' alt='!'/> ";}
if ($post['level']>=20 && $post['level']<=25){echo " <img src='images/medal/006.png' alt='!'/> ";}
if ($post['level']>=25 && $post['level']<=30){echo " <img src='images/medal/009.png' alt='!'/> ";}
if ($post['level']>=30 && $post['level']<=35){echo " <img src='images/medal/010.png' alt='!'/> ";}
if ($post['level']>=35 && $post['level']<=40){echo " <img src='images/medal/011.png' alt='!'/> ";}
if ($post['level']>=40 && $post['level']<=45){echo " <img src='images/medal/014.png' alt='!'/> ";}
if ($post['level']>=45 && $post['level']<=50){echo " <img src='images/medal/015.png' alt='!'/> ";}
if ($post['level']>=50 && $post['level']<=55){echo " <img src='images/icons/achievement_bronze.png' alt='!'/> ";}
if ($post['level']>=55 && $post['level']<=60){echo " <img src='images/icons/crown.png' alt='!'/> ";}
}
$q=db_query("SELECT * FROM `kolhoz_gifts` WHERE `id_user` = '$ank[id]' ORDER BY `id` DESC LIMIT 9");
while ($post = db_fetch_array($q))
{
}

if(isset($mc, $mcu) && $mcu['status']<=3 && !isset($uctu))echo "<li><img width='16' height='16' src='images/icons/guild.png' alt='o'> ".($ank['level']>=10?"<a href='?user=$ank[id]&inct".csrf_q()."'>":"<span>")."Пригласить в колхоз".($ank['level']>=10?"</a>":"</span> <span class='minor'></span>")."</li>";
echo "<li><span><img width='16' height='16' src='images/icons/work_log.png' alt='o'> <a href='?user=$ank[id]&history'>Трудовая книжка</a> <span class='title'>(<span>".db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_history` WHERE `id_user` = '$ank[id]'"),0)."</span>)</span></li>";
echo "<li></span><img width='16' height='16' src='images/icons/rating.png' alt='o'> <a href='?dostig=$ank[id]'>Достижения</a> <span class='title'>(<span>$ank[dostig]</span>)</span>
<li><img width='16' height='16' src='images/icons/chat.png' alt='o'> <a href='?communication=$ank[id]'>Общение</a></li>
</li>";
if($ank['id']!=$ku['id'])
{
echo "<li></li>";
}
echo "</ul>";
if($ank['id']==$ku['id'])
{




}
if($ku['status']>0)echo "<br><div><img src='images/icons/rules.png'> <a href='?user=$ank[id]&bans'>История нарушений</a></div>";
if($ku['status']>0){
echo"Возможные мульты:<br/>";
$qi = db_query('SELECT `id`, `nick` FROM `kolhoz_user` WHERE `ip` = ? AND `nick` <> ? ORDER BY `level` DESC LIMIT 10', [(string)$ank['ip'], (string)$ank['nick']]);
while($row=db_fetch_array($qi))
{
echo "<a href='?user=$row[id]'>".hsc($row['nick'])."</a><br/>";
}
}
echo "</div>";
include_once 'inc/foot.php';
?>
