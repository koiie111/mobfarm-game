<?php 
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `id_collective` = '$ct[id]' AND `type` = 'razdel'"),0)==0)
{
db_querll("INSERT INTO `kolhoz_collective_club` SET `name` = 'Наш форум', `type` = 'razdel', `mother` = '0', `time` = '$time', `pos` = '1', `id_collective` = '$ct[id]', `guest` = '0'");
db_querll("INSERT INTO `kolhoz_collective_club` SET `name` = 'Гостевой', `type` = 'razdel', `mother` = '0', `time` = '$time', `pos` = '2', `id_collective` = '$ct[id]', `guest` = '1'");
}
if(intval($_GET['club'])!=NULL) $forum=db_row('SELECT * FROM `kolhoz_collective_club` WHERE `id` = ? AND `id_collective` = ?', [intval($_GET['club']), (int)$ct['id']]);
if(isset($forum) && $forum['type']=='tema')
{
$fk=db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `type` = 'komm' AND `mother` = '$forum[id]' ORDER BY `time` ASC LIMIT 1"));
$mother=db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `id` = '$forum[mother]'"));
if($mc['id']!=$ct['id'] && $mother['guest']==0)
{
header("Location:?collective=$ct[id]&club");
exit;
}
if(isset($_GET['edit']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
echo '<div class="event"><h1>Редактирование топика</h1></div>';
if($_GET['edit']=='ok')
{
$name=$_POST['name'];
$msg=$_POST['msg'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if(!isset($err))
{
db_querll("UPDATE `kolhoz_collective_club` SET `name` = '".my_esc($name)."', `msg` = '".my_esc($msg)."' WHERE `id` = '$forum[id]'");
db_querll("UPDATE `kolhoz_collective_club` SET `msg` = '".my_esc($msg)."' WHERE `id` = '$fk[id]'");
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?collective=$ct[id]&club=$forum[id]&edit=ok' method='post'>".csrf_field()."<ul><li><label><div>Заголовок:</div><div><input type='text' class='wide' value='".hsc($forum['name'])."' name='name'></div></label></li><li><label><div>Сообщение:</div><div><textarea class='wide' rows='5' name='msg'>".hsc($forum['msg'])."</textarea></div></label></li><li><input type='submit' value='Сохранить'></li></ul></form></div>";
include_once 'inc/foot.php';
}
if(isset($_GET['lock']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
csrf_check();
db_querll("UPDATE `kolhoz_collective_club` SET `locked` = '".($forum['locked']==1?"0":"1")."' WHERE `id` = '$forum[id]'");
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
if(isset($_GET['pin']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
csrf_check();
db_querll("UPDATE `kolhoz_collective_club` SET `pined` = '".($forum['pined']==1?"0":"1")."' WHERE `id` = '$forum[id]'");
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
if(isset($_GET['del']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
if($_GET['del']=='ok')
{
csrf_check();
db_querll("delete from `kolhoz_collective_club` where `mother` = '$forum[id]' and `type` = 'komm'");
db_querll("delete from `kolhoz_collective_club` where `id` = '$forum[id]' and `type` = 'tema'");
header("Location:?collective=$ct[id]&club=$mother[id]");
exit;
}
echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><div class="content block"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?collective='.$ct['id'].'&club='.$forum['id'].'&del=ok'.csrf_q().'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?collective='.$ct['id'].'&club='.$forum['id'].'"><span>
Нет, отказываюсь</span></a></li></ul></div>';
include_once 'inc/foot.php';
}
if(isset($_GET['del_komm']) && intval($_GET['del_komm'])!=NULL && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `id` = ? AND `type` = 'komm' AND `id` != '$fk[id]'", [intval($_GET['del_komm'])]),0)!=0 && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
csrf_check();
db_querll("delete from `kolhoz_collective_club` where `mother` = '$forum[id]' and `type` = 'komm' and `id` = ?", [intval($_GET['del_komm'])]);
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&club=$mother[id]'>".hsc($mother['name'])."</a> / ".hsc($forum['name'])."</h1></div>";
if(isset($_GET['otv']) && intval($_GET['otv'])!=NULL && intval($_GET['otv'])!=$ku['id'] && ($otv=db_row('SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?', [intval($_GET['otv'])])))
{
$otvu=$otv;
}
if(isset($_GET['add']) && $_GET['add']=='ok' && $forum['locked']==0)
{
$msg=$_POST['msg'];
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if(!isset($err))
{
db_querll("INSERT INTO `kolhoz_collective_club` SET `msg` = '".my_esc($msg)."', `id_user` = '$ku[id]', `type` = 'komm', `mother` = '$forum[id]', `time` = '$time', `id_collective` = '$ct[id]'".(isset($otv)?", `otvet` = '$otv[id]'":null)."");
if(isset($otv))
{
db_query("INSERT INTO `jurnal` (`id_user`,`id_kont`,`gde`,`gde_id`,`time`) VALUES ('$otv[id]','$ku[id]','dk','$chat[id]','$time')");
}
db_querll("UPDATE `kolhoz_collective_club` SET `time_obnov` = '$time' WHERE `id` = '$forum[id]'");
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
}
echo "<div class='content'><div class='content block'>";
echo "<ul>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `type` = 'komm' AND `mother` = '$forum[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `type` = 'komm' AND `mother` = ? ORDER BY `time` ASC LIMIT $start, $set[p_str]", [(int)$forum['id']]);
require_once __DIR__ . '/lib/message_authors.php';
$clubMessages=[];
while($post=db_fetch_array($q)) $clubMessages[]=$post;
$clubAuthors=message_author_rows($clubMessages);
foreach($clubMessages as $post)
{
$ank=$clubAuthors[(int)$post['id_user']] ?? null;
if (!$ank) continue;
$anku=$ank;
echo "<li><div><span class='small'><span>";
echo on_k($ank['id'], $ank);
unset($otvet, $otvetu);
if($post['otvet']!=0 && ($replyUser=$clubAuthors[(int)$post['otvet']] ?? null))
{
$otvet=$replyUser;
$otvetu=$otvet;
}
echo "<a class='' href='?user=$ank[id]'>".nc($ank['id'], $ank)."</a></span> <span class='minor'><span>".vremja($post['time'])."</span></span></span>
<span class='title'><p>".(isset($otvet)?"".($ku['id']==$otvet['id']?"<span class='rare'>":null).hsc($otvetu['nick']).($ku['id']==$otvet['id']?"</span>":null).", ":null)."".output_text($post['msg'], $ank['id'], $ank)."</p></span></div><div class='small'>".($fk['id']!=$post['id']?"".($forum['locked']==0?"".($ank['id']!=$ku['id']?"<a class='minor' href='?collective=$ct[id]&club=$forum[id]&otv=$ank[id]'>[ответить]</a>":null)."":null)."":null)."";
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null) && $post['id']!=$fk['id'])echo " <a class='small minor' href='?collective=$ct[id]&club=$forum[id]&del_komm=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div></li>";
}
if($forum['locked']==0)echo "<form action='?collective=$ct[id]&club=$forum[id]&add=ok".(isset($otv)?"&otv=$otv[id]":null)."' method='post'>".csrf_field()."<ul><li><label><div>Сообщение".(isset($otv)?" для ".hsc($otvu['nick'])."":null)."</div><div><textarea class='wide' rows='5' name='msg'></textarea></div></label></li><li><input type='submit' value='Написать'></li></ul></form>";
else echo "<div class='pt minor'>Топик закрыт.</div>";
if ($k_page>1)str("?collective=$ct[id]&club=$forum[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<ul class='pt'>";
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))echo "<li><img alt='o' width='' height='16' src='images/icons/moderate.png'> <a href='?collective=$ct[id]&club=$forum[id]".(!isset($_GET['moderate'])?"&moderate":null)."'>Управление</a></li>";
if(isset($_GET['moderate']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))
{
echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_pin.png'> <a href='?collective=$ct[id]&club=$forum[id]&pin".csrf_q()."'><span>".($forum['pined']==0?"При":"От")."крепить</span></a></li>";
echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_close.png'> <a href='?collective=$ct[id]&club=$forum[id]&lock".csrf_q()."'><span>".($forum['locked']==0?"За":"От")."крыть</span></a></li>";
echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_move.png'> <a href='?collective=$ct[id]&club=$forum[id]&moderate".(!isset($_GET['replace'])?"&replace":null)."'>Перенести</a><br></li>";
if(isset($_GET['replace']))
{
if($_GET['replace']=='ok' && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `id` = ? AND `type` = 'razdel' AND `id_collective` = '$ct[id]'", [intval($_POST['forum'])]),0)!=0)
{
db_querll("UPDATE `kolhoz_collective_club` SET `mother` = ? WHERE `id` = '$forum[id]'", [intval($_POST['forum'])]);
header("Location:?collective=$ct[id]&club=$forum[id]"); exit;
}
echo "<li>";
echo "<form method='post' action='?collective=$ct[id]&club=$forum[id]&moderate&replace=ok'>".csrf_field()."<div>Перенос топика \"<span>".hsc($forum['name'])."</span>\"</div><label>Новый раздел<br>";
echo "<select name='forum'>";
$q=db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `id` != '$mother[id]' AND `type` = 'razdel' AND `id_collective` = '$ct[id]'");
while($post=db_fetch_array($q))
{
echo "<option value='$post[id]'>".hsc($post['name'])."</option>";
}
echo "</label><br><input type='submit' value='Перенести'></form></li>";
}
}
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))echo "<li><img alt='o' width='16' height='16' src='images/icons/delete.png'> <a href='?collective=$ct[id]&club=$forum[id]&del'>Удалить</a></li>";
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_edit.png'> <a href='?collective=$ct[id]&club=$forum[id]&edit'>Изменить</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
if(isset($forum) && $forum['type']=='razdel')
{
if($mc['id']!=$ct['id'] && $forum['guest']==0)
{
header("Location:?collective=$ct[id]&club");
exit;
}
if(isset($_GET['add']) && $mc['id']==$ct['id'])
{
echo '<div class="event"><h1>Создание топика</h1></div>';
if($_GET['add']=='ok')
{
$name=$_POST['name'];
$msg=$_POST['msg'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if(!isset($err))
{
db_querll("INSERT INTO `kolhoz_collective_club` SET `name` = '".my_esc($name)."', `msg` = '".my_esc($msg)."', `id_user` = '$ku[id]', `type` = 'tema', `mother` = '$forum[id]', `time` = '$time', `time_obnov` = '$time', `id_collective` = '$ct[id]'");
$id=db_insert_id();
db_querll("INSERT INTO `kolhoz_collective_club` SET `msg` = '".my_esc($msg)."', `id_user` = '$ku[id]', `type` = 'komm', `mother` = '$id', `time` = '$time', `id_collective` = '$ct[id]'");
header("Location:?collective=$ct[id]&club=$id");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?collective=$ct[id]&club=$forum[id]&add=ok' method='post'>".csrf_field()."<ul><li><label><div>Заголовок:</div><div><input type='text' class='wide' value='' name='name'></div></label></li><li><label><div>Сообщение:</div><div><textarea class='wide' rows='5' name='msg'></textarea></div></label></li><li><input type='submit' value='Написать'></li></ul></form></div>";
include_once 'inc/foot.php';
}
if(isset($_GET['edit']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))
{
echo '<div class="event"><h1>Редактирование раздела</h1></div>';
if(isset($_POST['name']))
{
$name=$_POST['name'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if(!isset($err))
{
db_querll("UPDATE `kolhoz_collective_club` SET `name` = '".my_esc($name)."' WHERE `id` = '$forum[id]'");
header("Location:?collective=$ct[id]&club=$forum[id]");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form method='post'>".csrf_field()."<ul><li><label><div>Название:</div><div><input type='text' class='wide' value='".hsc($forum['name'])."' name='name'></div></label></li>";
echo "<li><input type='submit' value='Сохранить'></li></ul></form></div>";
include_once 'inc/foot.php';
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&club'>Дом культуры</a> / ".hsc($forum['name'])."</h1></div>";
echo '<div class="content"><div class="content block"><ul>';
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `type` = 'tema' AND `mother` = '$forum[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `type` = 'tema' AND `mother` = '$forum[id]' ORDER BY `pined` DESC, `time_obnov` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
echo "<li><div>".($post['locked']==1?"<img width='16' height='16' src='images/icons/forum_topic_closed.png' alt='x' title='x'>":"<img width='16' height='16' src='images/icons/forum_topic.png' alt='*' title='*'>")." <a href='?collective=$ct[id]&club=$post[id]'><span style='font-weight:bold'>".hsc($post['name'])."</span></a></div><div class='small'></div></li>";
}
if ($k_page>1)str("?collective=$ct[id]&club=$forum[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<ul class='pt'>";
echo "<li></li>";
if($mc['id']==$ct['id'])echo "<li><img width='16' height='16' src='images/icons/forum_topic_new.png' alt='*' title='*'> <a href='?collective=$ct[id]&club=$forum[id]&add'>Создать топик</a></li>";
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_edit.png'> <a href='?collective=$ct[id]&club=$forum[id]&edit'>Изменить название</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
if (isset($_GET['up']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))
{
csrf_check();
$up=db_fetch_assoc(db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `id` = ? AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1", [intval($_GET['up'])]));
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `pos` < '$up[pos]' AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1"),0)!=0)
{
db_querll("UPDATE `kolhoz_collective_club` SET `pos` = '".($up['pos'])."' WHERE `pos` = '".($up['pos']-1)."' AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1");
db_querll("UPDATE `kolhoz_collective_club` SET `pos` = ? WHERE `id` = ? AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1", [$up['pos']-1, intval($_GET['up'])]);
}
}
elseif (isset($_GET['down']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))
{
csrf_check();
$down=db_fetch_assoc(db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `id` = ? AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1", [intval($_GET['down'])]));
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_club` WHERE `pos` > '$down[pos]' AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1"),0)!=0)
{
db_querll("UPDATE `kolhoz_collective_club` SET `pos` = '".($down['pos'])."' WHERE `pos` = '".($down['pos']+1)."' AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1");
db_querll("UPDATE `kolhoz_collective_club` SET `pos` = ? WHERE `id` = ? AND `type` = 'razdel' AND `id_collective` = '$ct[id]' LIMIT 1", [$down['pos']+1, intval($_GET['down'])]);
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Дом культуры</h1></div>";
echo '<div class="content"><div class="content block"><ul>';
$q=db_querll("SELECT * FROM `kolhoz_collective_club` WHERE `type` = 'razdel' AND `id_collective` = '$ct[id]'".($mc['id']!=$ct['id']?" AND `guest` = '1'":null)." ORDER BY `pos` ASC");
while($post=db_fetch_array($q))
{
echo "<li><img width='16' height='16' src='images/icons/forum.png' alt='*' title='*'> <a href='?collective=$ct[id]&club=$post[id]'><span>".hsc($post['name'])."</span></a>";
if(isset($_GET['moderate']) && can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))echo "<a href='?collective=$ct[id]&club&moderate&up=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/up.png' alt='o'></a> <a href='?collective=$ct[id]&club&moderate&down=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/down.png' alt='o'></a>";
echo "</li>";
}
echo "</ul>";
if(can_moderate_club($mc ?? null, $ct ?? null, $mcu ?? null, 2))
{
echo "<ul class='pt'>";
echo "<li><img width='16' height='16' src='images/icons/moderate.png' alt='o'> <a href='?collective=$ct[id]&club".(!isset($_GET['moderate'])?"&moderate":null)."'>Управление</a></li>";
echo "</ul>";
}
echo "</div>";
include_once 'inc/foot.php';
?>