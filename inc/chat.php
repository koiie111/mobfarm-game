<?php 
if(intval($_GET['chat'])!=NULL && ($chat=db_row("SELECT * FROM `kolhoz_chat` WHERE `id` = ? AND `type` = 'room'".($ku['status']<=1?" AND `admod` = '0'":''), [intval($_GET['chat'])])))
{
if($chat['id'] != 0){
	db_query("UPDATE `kolhoz_user` SET `chat_read`=1 WHERE `id`='".$ku['id']."'");
	if(db_num_rows(db_query("SELECT `id` FROM `kolhoz_chat_viewers` WHERE `id_user`='".$ku['id']."' AND `id_room`='".$chat['id']."'")) != 0){
		db_query("UPDATE `kolhoz_chat_viewers` SET `time`='".time()."' WHERE `id_user`='".$ku['id']."' AND `id_room`='".$chat['id']."'");
	}else{
		db_query("INSERT INTO `kolhoz_chat_viewers` SET `id_user`='".$ku['id']."', `id_room`='".$chat['id']."', `time`='".time()."'");
	}
	$ku['chat_read'] = 1;
}
if(isset($_GET['edit']) && can_moderate_chat($ku))
{
if($_GET['edit']=='ok')
{
$name=$_POST['name'];
$opis=$_POST['opis'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if(!isset($err))
{
if($_POST['admod']==1)$admod=1;else $admod=0;
db_query("UPDATE `kolhoz_chat` SET `name` = ?, `opis` = ?, `admod` = '$admod' WHERE `id` = '$chat[id]'", [(string)$name, (string)$opis]);
header("Location:?chat=$chat[id]");
exit;
}
}
echo '<div class="content"><div class="block">';
echo "<form action='?chat=$chat[id]&edit=ok' method='post'>".csrf_field()."<ul><li><label><div>Название:</div><div><input type='text' class='wide' value='".hsc($chat['name'])."' name='name'></div></label></li><li><label><div>Описание:</div><div><textarea class='wide' rows='5' name='opis'>".hsc($chat['opis'])."</textarea></div></label></li>";
echo "<input type='checkbox' name='admod' value='1'".($chat['admod']==1?" checked='checked'":null)."> <span>Давать доступ только администрации</span><br/>";
echo "<li><input type='submit' value='Создать'></li></ul></form></div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['clean']) && can_moderate_chat($ku))
{
if($_GET['clean']=='ok')
{
csrf_check();
db_query("delete from `kolhoz_chat` where `mother` = '$chat[id]' and `type` = 'komm'");
header("Location:?chat=$chat[id]"); exit;
}
else echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><div class="block"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?chat='.$chat['id'].'&clean=ok'.csrf_q().'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?chat='.$chat['id'].'"><span>
Нет, отказываюсь</span></a></li></ul></div>';
include_once 'inc/foot.php';
}
elseif(isset($_GET['del_komm']) && intval($_GET['del_komm'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_chat` WHERE `id` = ? AND `type` = 'komm'", [intval($_GET['del_komm'])]),0)!=0 && can_moderate_chat($ku))
{
csrf_check();
db_query("delete from `kolhoz_chat` where `mother` = '$chat[id]' and `type` = 'komm' and `id` = ?", [intval($_GET['del_komm'])]);
header("Location:?chat=$chat[id]"); exit;
}
elseif(isset($_GET['del']) && can_moderate_chat($ku))
{
if($_GET['del']=='ok')
{
csrf_check();
db_query("delete from `kolhoz_chat` where `mother` = '$chat[id]' and `type` = 'komm'");

header("Location:?chat"); exit;
}
else echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><div class="block"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?chat='.$chat['id'].'&del=ok'.csrf_q().'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?chat='.$chat['id'].'"><span>
Нет, отказываюсь</span></a></li></ul></div>';
include_once 'inc/foot.php';
}
else
{
if(isset($_GET['otv']) && intval($_GET['otv'])!=NULL && intval($_GET['otv'])!=$ku['id'] && ($otv=db_row('SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?', [intval($_GET['otv'])])))
{
$otvu=$otv;
}
echo "<div class='event'><h1>".hsc($chat['name'])."</h1></div>";
echo '<div class="content"><div class="block"><ul>';
echo "<div><div><img alt='o' width='16' height='16' src='images/icons/refresh.png'> <a href='?chat=$chat[id]&write'>Обновить</a> <img width='16' height='16' src='images/icons/chat.png' alt='o'> <a href='?chat'>Чаты</a></div><div><img width='16' height='16' src='images/icons/rules.png' alt='o'> <a href='?online&admin'>Позвать
модератора</a></div></div>";
echo "</div></div>";
header("Refresh: 120; url=?chat=$chat[id]&write&".random_int(1000,9999));
echo '<div class="content"><div class="block">';




if($chat['id']==621){
include_once 'inc/umnik.php';
}



if(isset($_GET['add']) && $_GET['add']=='ok' && isset($_GET['write']) && !isset($molchi))
{

$msg=$_POST['msg'];
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if($ku['level']<=9)
{
$err=1;
err_game("Писать в чате можно с 10 уровня.");
}
if(!isset($err))
{
 $msg = preg_replace('<script>' , '' , $msg); $msg = preg_replace('</script>' , '' , $msg);  $msg = preg_replace('<SCRIPT>' , '' , $msg); $msg = preg_replace('</SCRIPT>' , '' , $msg);
db_query("INSERT INTO `kolhoz_chat` SET `msg` = ?, `id_user` = '$ku[id]', `type` = 'komm', `mother` = '$chat[id]', `time` = '$time'".(isset($otv)?", `otvet` = '$otv[id]'":null)."", [(string)$msg]);
db_query("UPDATE `kolhoz_chat` SET `last_active`='".time()."' WHERE `id`='".$chat['id']."'");
db_query("UPDATE `kolhoz_user` SET `chat_read`='0'");
header("Location:?chat=$chat[id]&write=yes");
exit;
}
}
if(isset($_GET['write']))
{
if(!empty($ban['id']))
{
echo "<ul class='pt'>
<div>
<li class='major'><span>".($ban['izg']==1?'Изгнание':"Обет Молчания до ".vremja($ban['time']))."</span>, выдал".($us_ban['pol']==0?'a':null)." <span>";
echo on_k($us_ban['id']);
echo "<a href='?user=$us_ban[id]'>".nc($us_ban['id'])."</a></span><span>, (".output_text($ban['msg']).")</span></li></div></ul>";
}
if(isset($_GET['write']))echo "<div><form action='?chat=$chat[id]&write=yes&add=ok".(isset($otv)?"&otv=$otv[id]":null)."' method='post'>".csrf_field()."<label>Сообщение".(isset($otv)?" для ".hsc($otvu['nick'])."":null).":<br><textarea class='wide' rows='2' name='msg'></textarea></label><br><input type='submit' value='Отправить'></form></div>";
}
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_chat` WHERE `type` = 'komm' AND `mother` = '$chat[id]'"),0);
if ($k_post==0)
{
echo "Пусто...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'komm' AND `mother` = '$chat[id]' ORDER BY `time` DESC LIMIT $start, $set[p_str]");
require_once __DIR__ . '/lib/message_authors.php';
$messages=[];
while($post=db_fetch_array($q)) $messages[]=$post;
require_once __DIR__ . '/lib/catalog.php';
$authors=message_author_rows($messages);
$smiles = $messages ? catalog_smile_replacements() : [];
foreach($messages as $post)
{
$author=$authors[(int)$post['id_user']] ?? false;
$ank=$author ?: ['id'=>(int)$post['id_user']];
$otvet = $authors[(int)$post['otvet']] ?? null;
echo "<li class='pt'><div><span>";
echo on_k($ank['id'],$author);
echo " <a class='' href='?user=$ank[id]'><span>".nc($ank['id'],$author)."</span></a></span> <span class='minor small'> <span>".vremja($post['time'])."</span></div><div class='title'><p>".(isset($otvet)?"".($ku['id']==$otvet['id']?"<span class='rare'>":null)."".hsc($otvet['nick'])."".($ku['id']==$otvet['id']?"</span>":null).", ":null)."".output_text($post['msg'], $ank['id'], $author, $smiles)."</p></div><div>".($ank['id']!=$ku['id']?"<a class='small minor' href='?chat=$chat[id]&otv=$ank[id]&write'>[ответить]</a>":null)."";
if(can_moderate_chat($ku))echo " <a class='small minor' href='?chat=$chat[id]&del_komm=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div></li>";
}
if ($k_page>1)str("?chat=$chat[id]&write&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<ul class='pt'>";
echo "<li></li>";
echo "</ul></div>";
echo '<div class="content"><div class="block"><ul>';
echo "<div><img width='16' height='16' src='images/icons/smiles.png' alt='o'> <a href='?smiles'>Смайлы</a></div>";

if(can_moderate_chat($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/delete.png'> <a href='?chat=$chat[id]&clean'>Очистить комнату</a></li>";
if(can_moderate_chat($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_edit.png'> <a href='?chat=$chat[id]&edit'>Изменить название</a></li>";
echo "<li><img width='16' height='16' src='images/icons/chat.png' alt='o'> <a href='?chat'>Чаты</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
}
else
{
if(isset($_GET['add']) && can_moderate_chat($ku))
{
echo '<div class="event"><h1>Создание комнаты</h1></div>';
if($_GET['add']=='ok')
{
$name=$_POST['name'];
$opis=$_POST['opis'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if(!isset($err))
{
if($_POST['admod']==1)$admod=1;else $admod=0;
$pos=db_result(db_query("SELECT MAX(`pos`) FROM `kolhoz_chat` WHERE `type` = 'room'"), 0)+1;
db_query("INSERT INTO `kolhoz_chat` SET `name` = ?, `id_user` = '$ku[id]', `type` = 'room', `mother` = '0', `time` = '$time', `admod` = '$admod', `pos` = '$pos', `opis` = ?", [(string)$name, (string)$opis]);
header("Location:?chat");
exit;
}
}
echo '<div class="content"><div class="block">';
echo "<form action='?chat&add=ok' method='post'>".csrf_field()."<ul><li><label><div>Название:</div><div><input type='text' class='wide' value='' name='name'></div></label></li><li><label><div>Описание:</div><div><textarea class='wide' rows='5' name='opis'></textarea></div></label></li>";
echo "<input type='checkbox' name='admod' value='1'> <span>Давать доступ только администрации</span><br/>";
echo "<li><input type='submit' value='Создать'></li></ul></form></div>";
include_once 'inc/foot.php';
}
else
{
if (isset($_GET['up']) && can_moderate_chat($ku))
{
csrf_check();
$up=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `id` = ? AND `type` = 'room' LIMIT 1", [intval($_GET['up'])]));
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_chat` WHERE `pos` < '$up[pos]' AND `type` = 'room' LIMIT 1"),0)!=0)
{
db_query("UPDATE `kolhoz_chat` SET `pos` = '".($up['pos'])."' WHERE `pos` = '".($up['pos']-1)."' AND `type` = 'room' LIMIT 1");
db_query("UPDATE `kolhoz_chat` SET `pos` = '".($up['pos']-1)."' WHERE `id` = ? AND `type` = 'room' LIMIT 1", [intval($_GET['up'])]);
}
}
elseif (isset($_GET['down']) && can_moderate_chat($ku))
{
csrf_check();
$down=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_chat` WHERE `id` = ? AND `type` = 'room' LIMIT 1", [intval($_GET['down'])]));
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_chat` WHERE `pos` > '$down[pos]' AND `type` = 'room' LIMIT 1"),0)!=0)
{
db_query("UPDATE `kolhoz_chat` SET `pos` = '".($down['pos'])."' WHERE `pos` = '".($down['pos']+1)."' AND `type` = 'room' LIMIT 1");
db_query("UPDATE `kolhoz_chat` SET `pos` = '".($down['pos']+1)."' WHERE `id` = ? AND `type` = 'room' LIMIT 1", [intval($_GET['down'])]);
}
}
echo "<div class='event'><h1>Куда идем?</h1></div>";
echo '<div class="content"><div class="block"><ul>';
$q=db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'room'".($ku['status']<=0?" AND `admod` = '0'":null)." ORDER BY `pos` ASC");
while($post=db_fetch_array($q))
{
echo "<li><div><img width='16' height='16' src='images/icons/chat.png' alt='o'> <a href='?chat=$post[id]&write'><span>".hsc($post['name'])."</span></a> <span class='title'> (".(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_chat` WHERE `mother`='".$post['id']."' order by `type` = 'komm'"),0)).")".(strlen2($post['opis'])!=NULL?"<div class='minor small'>".hsc($post['opis'])."</div>":null)."";  
$lst_act_chat = db_fetch_assoc(db_query("SELECT `time` FROM `kolhoz_chat_viewers` WHERE `id_user`='".$ku['id']."' AND `id_room`='".$post['id']."'"));
if(($lst_act_chat['time'] ?? 0) < $post['last_active']){
	echo "(*)</span>";
}else{
	echo "</span>";
}
echo "</div>";
if(isset($_GET['moderate']) && can_moderate_chat($ku))echo "<a href='?chat&moderate&up=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/up.png' alt='o'></a> <a href='?chat&moderate&down=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/down.png' alt='o'></a>";
echo "</li>";
}
echo "</ul></div>";
echo '<div class="content"><div class="block">';
if(can_moderate_chat($ku))echo "<li><img width='16' height='16' src='images/icons/moderate.png' alt='o'> <a href='?chat".(!isset($_GET['moderate'])?"&moderate":null)."'>Управление</a></li><li><img width='16' height='16' src='images/icons/chat.png' alt='*' title='*'> <a href='?chat&add'>Создать комнату</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
}
?>