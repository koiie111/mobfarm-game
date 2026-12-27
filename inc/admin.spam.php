<?php 
require_admin();
if (isset($_GET['del'], $_GET['ok'])) csrf_check();
if(isset($_GET['add'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Добавить</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_POST['ok']))
{


if (!isset($_POST['eto'], $_POST['na'], $_POST['spam_level'], $_POST['gold_m'], $_POST['gold_c'], $_POST['gold_d'])) { err_game('Заполните все обязательные поля.'); }
else {
$na=db_escape($_POST['na']);
$eto=db_escape($_POST['eto']);
$act = (isset($_POST['act']) ? intval($_POST['act']) : 0);
$ban = (isset($_POST['ban']) ? intval($_POST['ban']) : 0);
$type = (isset($_POST['type']) ? intval($_POST['type']) : 0);
$spam_level = intval($_POST ['spam_level']);

$gold_m=intval($_POST['gold_m']);

$gold_c=intval($_POST['gold_c']);

$gold_d=intval($_POST['gold_d']);

if($gold_m>0){$gold_mw=($gold_m*60);}else{$gold_mw=0;}

if($gold_c>0){$gold_cw=($gold_c*3600);}else{$gold_cw=0;}

if($gold_d>0){$gold_dw=($gold_d*86400);}else{$gold_dw=0;}


$ban_time =$gold_dw+$gold_cw+$gold_mw+$time;
if($ban=='0'){$gold='0';}
if($ban=='1'){$gold=$ban_time;}
if($ban=='2'){$gold='0';}

if(!isset($err)){db_query("INSERT INTO `spam` SET `eto` = '$eto',`na` = '$na',`act` = '$act',`ban` = '$ban',`ban_time` = '$gold',`spam_level` = '$spam_level',`type` = '$type'");}
header("location: ?admin=$admin"); exit;}}

echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "<li>Текст:</br><input name='eto' type='text' maxlength='32' value=''></li>";
echo "<li>Заменяем на:</br><input name='na' type='text' maxlength='32' value=''></li>";
echo "<li>Тип:</li>";
echo"<li><input type='radio' name='type' value='0' checked='checked'> Анти-мат <input type='radio' name='type' value='1'>Анти-реклама</br>";
echo "<li>Наказание:</li>";
echo"<li><input type='radio' name='ban' value='0' checked='checked'> Нет <input type='radio' name='ban' value='1'> Обет молчания <input type='radio' name='ban' value='2'> Изгнание </br>";
echo "<li>Банить на:</br>Дней /Часов/минут </br><input name='gold_d' type='text' maxlength='2' size='2' value=''> <input name='gold_c' type='text' maxlength='2' size='2' value=''> <input name='gold_m' type='text' maxlength='2' size='2' value=''></li>";
echo "<li>Уровень спама увеличивается на:<br /><input name='spam_level' type='text' maxlength='3' size='3' value=''></li>";
echo "<li><input type='checkbox'  name='act' value='1' /> Запись активна</li>";
echo "<input value='Добавить' type='submit' name='ok' /></br>";
echo "</form></div>";
include_once 'inc/foot.php';}








if(isset($_GET['edit']) && intval($_GET['edit'])!=NULL && ($edit=db_row("SELECT * FROM `spam` WHERE `id` = ?", [intval($_GET['edit'])])))
{

echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Редактировать</h1></div>";
echo '<div class="content"><div class="block">';

if(isset($_POST['ok'])){
if (!isset($_POST['eto'], $_POST['na'], $_POST['spam_level'], $_POST['gold_m'], $_POST['gold_c'], $_POST['gold_d'])) { err_game('Заполните все обязательные поля.'); }
else {
$na=db_escape($_POST['na']);
$eto=db_escape($_POST['eto']);

$act = (isset($_POST['act']) ? intval($_POST['act']) : 0);
$ban = (isset($_POST['ban']) ? intval($_POST['ban']) : 0);
$type = (isset($_POST['type']) ? intval($_POST['type']) : 0);
$spam_level = intval($_POST ['spam_level']);

$gold_m=intval($_POST['gold_m']);

$gold_c=intval($_POST['gold_c']);

$gold_d=intval($_POST['gold_d']);

if($gold_m>0){$gold_mw=($gold_m*60);}else{$gold_mw=0;}

if($gold_c>0){$gold_cw=($gold_c*3600);}else{$gold_cw=0;}

if($gold_d>0){$gold_dw=($gold_d*86400);}else{$gold_dw=0;}

$ban_time =$gold_dw+$gold_cw+$gold_mw;
if($ban=='0'){$gold='0';}
if($ban=='1'){$gold=$ban_time;}
if($ban=='2'){$gold='0';}

if(!isset($err)){db_query("UPDATE `spam` SET `eto`='$eto',`na`='$na',`act`='$act',`ban`='$ban',`ban_time`='$gold',`spam_level`='$spam_level',`type`='$type' WHERE `id`='$edit[id]'");
header("Location:?admin=$admin"); exit;
}}}
function time_m($tl){
$d=3600*24;
$day=floor($tl/$d);
$tl=$tl-($d*$day);

$hour=floor($tl/3600);
$tl=$tl-(3600*$hour);

$minute=floor($tl/60);
$tl=$tl-(60*$minute);
return "$minute";}

function time_c($tl){
$d=3600*24;
$day=floor($tl/$d);
$tl=$tl-($d*$day);

$hour=floor($tl/3600);
$tl=$tl-(3600*$hour);

$minute=floor($tl/60);
$tl=$tl-(60*$minute);
return "$hour";}

function time_d($tl){
$hour=floor($tl/86400);
$tl=$tl-(86400*$hour);
return "$hour";}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "<li>Текст:</br><input name='eto' type='text' maxlength='32' value='$edit[eto]'></li>";
echo "<li>Заменяем на:</br><input name='na' type='text' maxlength='32' value='$edit[na]'></li>";
echo "<li>Тип:</li>";
echo"<li><input type='radio' name='type' value='0' ".($edit['type']==0?'checked="checked"':'null')."'> Анти-мат <input type='radio' name='type' value='1' ".($edit['type']==1?'checked="checked"':'null').">Анти-реклама</br>";
echo "<li>Наказание:</li>";
echo"<li><input type='radio' name='ban' value='0' ".($edit['ban']==0?'checked="checked"':'null')."'> Нет <input type='radio' name='ban' value='1' ".($edit['ban']==1?'checked="checked"':'null')."> Обет молчания <input type='radio' name='ban' value='2' ".($edit['ban']==2?'checked="checked"':'null')."> Изгнание </br>";
echo "<li>Банить на:</br>Дней /Часов/минут </br><input name='gold_d' type='text' maxlength='2' size='2' value='".time_d($edit['ban_time'])."'> <input name='gold_c' type='text' maxlength='2' size='2' value='".time_c($edit['ban_time'])."'> <input name='gold_m' type='text' maxlength='2' size='2' value='".time_m($edit['ban_time'])."'></li>";
echo "<li>Уровень спама увеличивается на:<br /><input name='spam_level' type='text' maxlength='3' size='3' value='$edit[spam_level]'></li>";
echo "<li><input type='checkbox' ".($edit['act']==1?'checked="checked"':'null')." name='act' value='1' />Запись активна</li>";
echo "<input value='Изменить' type='submit' name='ok' /></br>";
echo "</form>";

echo "<div><br/>&raquo; <a href='?admin=$admin&del=$edit[id]'>Удалить</a></div></div>";
include_once 'inc/foot.php';}



if(isset($_GET['del']) && intval($_GET['del'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_plant` WHERE `id` = ?", [intval($_GET['del'])]),0)!=0){
$del=db_fetch_array(db_query("SELECT * FROM `spam` WHERE `id` = ?", [intval($_GET['del'])]));
if(isset($_GET['ok'])){
db_query("DELETE FROM `spam` WHERE `id` = '$del[id]'");
header("Location:?admin=$admin"); exit;}
podtv("?admin=$admin&del=$del[id]&ok".csrf_q(),"?admin=$admin");
include_once 'inc/foot.php';
exit;}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="block">';


$k_post = db_result(db_query("SELECT COUNT(*) FROM `spam`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `spam` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q)){

echo"<li>Спам: <a href='/?admin=$admin&edit=$post[id]'><font color='red'>$post[eto]</font></a> заменено на: <font color='green'>$post[na]</font></li>";

echo"<li>".($post['act']==1?"<li><font color='green'>Активная запись</font></li>":"<li><font color='red'>Неактивная запись</font></li>")." ".($post['ban']==2?"<li><font color='green'>Изгнание</font></li>":null)." ".($post['ban']==1?"<li><font color='green'>Обет молчания : ".time_left($post['ban_time'])."</font></li>":null)."".($post['ban']==0?"<li><font color='green'>Наказания нет</font></li>":null)."
".($post['type']==0?"<li><font color='green'>Анти-мат</font></li>":null)."".($post['type']==1?"<li><font color='green'>Анти-реклама</font></li>":null)." Уровень спама : $post[spam_level]</li>";
}

if($k_page>1)str("?admin=$admin&",$k_page,$page); // Вывод страниц
echo"<div>&raquo; <a href='?admin=$admin&add'>Добавить</a></div>";
echo "</div>";
include_once 'inc/foot.php';
?>