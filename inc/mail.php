<?php 
////////////////////////
//// Pandcar © 2013 ////
////////////////////////

function cut_msg($text){
mb_internal_encoding("UTF-8");
$text = mb_substr($text, 0, 20);
return str_replace('','',$text);
}

if(isset($_GET['read_all']))
{
csrf_check();
db_querll("UPDATE `kolhoz_mail` SET `read` = '1' WHERE `id_user` = '$ku[id]' AND `type` = 'to' AND `read` = '0'");
header("Location:?mail"); exit;
}
elseif(isset($_GET['del_all']))
{
if(isset($_GET['ok']))
{
csrf_check();
$q=db_querll("SELECT * FROM `kolhoz_mail` WHERE `id_user` = '$ku[id]'");
while($post=db_fetch_array($q))
{
if($post['type']=='to' && $post['read']==1)db_exec('DELETE FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = ?', [(int)$post['id'], (int)$ku['id']]);
elseif($post['type']=='at')db_exec('DELETE FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = ?', [(int)$post['id'], (int)$ku['id']]);
}
header("Location:?mail"); exit;
}
podtv("?mail&del_all&ok".csrf_q(),"?mail");
include_once 'inc/foot.php';
}
elseif(isset($_GET['del']) && intval($_GET['del'])!=NULL && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = '$ku[id]' LIMIT 1", [intval($_GET['del'])]),0)!=0)
{
csrf_check();
db_exec('DELETE FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), (int)$ku['id']]);
header("Location:?mail"); exit;
}
elseif(isset($_GET['msg']) && intval($_GET['msg'])!=NULL && ($msg=db_row('SELECT * FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = ? LIMIT 1', [intval($_GET['msg']), (int)$ku['id']])))
{
if($msg['type']=='to' && $msg['read']==0)
{
db_exec("UPDATE `kolhoz_mail` SET `read` = '1' WHERE `id` = ? AND `id_user` = ? AND `type` = 'to'", [(int)$msg['id'], (int)$ku['id']]);
if ((int)$msg['id_kont'] > 0) {
    db_exec("UPDATE `kolhoz_mail` SET `read` = '1' WHERE `id` = ? AND `id_user` = ? AND `id_kont` = ? AND `type` = 'at'", [(int)$msg['id'] + 1, (int)$msg['id_kont'], (int)$ku['id']]);
}
// Прочтение не прерывает возможную отправку жалобы в этом же запросе.
}
$ank=player_display_row($msg['id_kont']);
$anku=$ank;
if(isset($_GET['jalobgo']))
{
echo "<div class='event'><h1>Жалоба</h1></div><div class='content'><div class='content block'>";
echo "Вы подаете жалобу на:<br>".output_text
($msg['msg'], ($msg['type']=='to'?(int)$msg['id_kont']:$ku['id']),($msg['type']=='to'?$ank:($ku ?? null)))."<br>";
echo '<form action="?mail&msg='.$msg['id'].'&jalobgo&go" method="post">'.csrf_field().'';
echo 'Причина:<br/>';
echo '<textarea name="msggo"></textarea><br/>';
echo '<input type="submit" value="Отправить"/>';
echo '</form></div></div>';
if(isset($_GET['go'])){
csrf_check();
$msggo=htmlspecialchars(trim($_POST['msggo'] ?? ''));
db_exec("INSERT INTO `kolhoz_jalob` (`msg`, `id_jalob`, `id_user`, `id_who`, `msg_jalob`, `read`) VALUES (?, ?, ?, 0, ?, '0')", [$msggo, (string)$msg['id_kont'], (string)$ku['id'], (string)$msg['msg']]);
header("Location:?mail&msg=$msg[id]"); exit;
}
include_once 'inc/foot.php';
}
echo "<div class='event'><h1>Просмотр сообщения</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<ul><li><span class='minor'>".($msg['type']=='to'?"От":"Кому").":</span> <span>";
if($ank)echo on_k($ank['id'],$ank);
echo " ".($msg['id_kont']==0?"Почта":($ank?"<a class='' href='?user=$ank[id]'>".nc($ank['id'],$ank)."</a>":"Удалённый игрок"))."</span></li><li><div class='title'><p>".output_text($msg['msg'], ($msg['type']=='to'?(int)$msg['id_kont']:$ku['id']),($msg['type']=='to'?$ank:($ku ?? null)))."</p></div></li><li class='small minor'><span>".vremja($msg['time'])."</span></li>".(!$ank?"":"<li class='pt'><img width='16' height='16' src='images/mail/reply.png' alt='o'> <a href='?mail&new_msg=$ank[id]'>Ответить</a> | <img width='16' height='16' src='images/mail/complaint.png' alt='o'> <a href='?mail&msg=$msg[id]&jalobgo'>Жалоба</a><br>")." <img width='16' height='16' src='images/mail/delete_mail.png' alt='o'> <a href='?mail&del=$msg[id]".csrf_q()."'>Удалить</a> <img width='16' height='16' src='images/mail/delete_mail.png' alt='o'> <a href='?mail&del_all'> Удалить все</a>".($ank?" <img width='16' height='16' src='images/mail/correspondence.png' alt='o'> <a href='?mail&history=$ank[id]'>Переписка</a>":"")."</li></ul></div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['new_msg']))
{
if(isset($_GET['ok']) && isset($_POST['nick']) && isset($_POST['msg']))
{
$ank=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `nick` = ?", [(string)$_POST['nick']]));
$anku=$ank;
if(!$ank)
{
$err=1;
err_game("Фермер не найден");
}
if($_POST['msg']==NULL)
{
$err=1;
err_game("Тест");
}
if(($_POST['time'] ?? 0)>3600)
{
$err=1;
err_game("Сообщение слишком короткое");
}
if(($ank['mail'] ?? 0)==1)
{
$err=1;
err_game("Почта закрыта игроком ".$ank['nick']."!");
}
if($ank && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = '$ank[id]' AND `id_ank` = '$ku[id]' LIMIT 1"),0)!=0)
{
$err=1;
err_game("Этот пользователь внес Вас в чёрный список, Вы не можете отправлять ему сообщения.");
}
if ($ank && $ank['ank_mails'] == '2' && $ank['id'] != $ku['id'] && (int)db_val('SELECT COUNT(*) FROM kolhoz_friends WHERE id_user = ? AND id_ank = ?', [(int)$ank['id'], (int)$ku['id']]) === 0)
{
$err=1;
err_game("Этот пользователь принимает письма только от друзей.");
}
if($ku['level']<9)
{
$err=1;
err_game("Писать в почте можно после того как наберете 10ур.");
}
{
}
if(!isset($err))
{
db_querll("INSERT INTO `kolhoz_mail` SET `id_user` = '$ank[id]', `id_kont` = '$ku[id]', `msg` = ?, `time` = '$time', `type` = 'to'", [(string)$_POST['msg']]);
db_querll("INSERT INTO `kolhoz_mail` SET `id_user` = '$ku[id]', `id_kont` = '$ank[id]', `msg` = ?, `time` = '$time', `type` = 'at', `read` = '1'", [(string)$_POST['msg']]);
$_SESSION['msg_ok']=1;
$_SESSION['msg_okk']=$ank['id'];
header("Location:?mail"); exit;
}
}
else
{
if($_GET['new_msg']!=NULL && is_numeric(intval($_GET['new_msg'])) && ($ank=db_row('SELECT `id`, `nick`, `status` FROM `kolhoz_user` WHERE `id` = ?', [intval($_GET['new_msg'])])))
{
$anku=$ank;
}
}
echo '<div class="content"><div class="content block">';
$ban=db_fetch_array(db_querll("SELECT * FROM `kolhoz_ban` WHERE `id_user` = '$ku[id]' AND (`time` > '$time' OR `izg` = '1') ORDER BY `id` DESC LIMIT 1"));
$us_ban=$ban ? player_display_row($ban['id_who']) : false;if($ban)
{
echo "<li class='major'><span>".($ban['izg']==1?'Блок':"Бан до ".vremja($ban['time']))."</span>, выдал".($us_ban && $us_ban['pol']==0?'a':null)." <span>";
if ($us_ban) {
echo on_k($us_ban['id']);
echo "<a href='?user=$us_ban[id]'>".nc($us_ban['id'])."</a>";
} else echo "Удалённый модератор";
echo "</span><span>, (".output_text($ban['msg']).")</span></li></div></ul>";
} else {
echo "<form action='?mail&new_msg".(!empty($ank)?"=$ank[id]":null)."&ok' method='post'>".csrf_field()."<div><label>Кому:<br><input type='block' class='wide' value='".(!empty($ank)?"".hsc($anku['nick'])."":null)."' name='nick'></label></div><div><label>Сообщение: <br><textarea rows='5' class='wide' name='msg'></textarea></label></div><div><input type='submit' value='Отправить'></div></form></div>";
}
if(($ank['status'] ?? 0)==3 and $ku['status']<=2)
{
echo "</div>";
}
include_once 'inc/foot.php';
}
else
{
if(isset($_GET['history']) && intval($_GET['history'])!=NULL && ($history=db_row('SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?', [intval($_GET['history'])])))
{
$historyu=$history;
}
if(isset($_SESSION['msg_ok']))
{
$ak=player_display_row($_SESSION['msg_okk']);
$aku=$ak;
echo "<div class='feedback'><span class='info'>Ваше сообщение отправлено
'$aku[nick]'.</span><br></div>";
unset($_SESSION['msg_ok']);
unset($_SESSION['msg_okk']);
}
echo '<div class="content block">';
echo "<ul>";
if(!isset($history))echo "<img width='16' height='16' src='images/mail/mail_filter.png' alt='o'> ".(isset($_GET['new'])?"<a href='?mail'>":null)."<span>Все</span>".(isset($_GET['new'])?"</a>":null)." | ".(!isset($_GET['new'])?"<a href='?mail&new'>":null)."<span>Новые</br></span>".(!isset($_GET['new'])?"</a>":null)."";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_mail` WHERE ".(isset($history)?"`id_kont` = '$history[id]' AND `id_user` = '$ku[id]'":"".(isset($_GET['new'])?"`read` = '0' AND ":null)."`id_user` = '$ku[id]'").""),0);
if ($k_post==0)
{
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_mail` WHERE ".(isset($history)?"`id_kont` = '$history[id]' AND `id_user` = '$ku[id]'":"".(isset($_GET['new'])?"`read` = '0' AND ":null)."`id_user` = '$ku[id]'")." ORDER BY `time` DESC LIMIT $start, $set[p_str]");
require_once __DIR__ . '/lib/message_authors.php';
$messages=[];
while($post=db_fetch_array($q)) $messages[]=$post;
$authors=message_author_rows($messages,['id_kont']);
foreach($messages as $post)
{
$ank=$authors[(int)$post['id_kont']] ?? false;
$anku=$ank;
echo "<br><div><div><img width='20' height='20' src='images/mail/";
if($post['type']=='to'){
if($post['read']==0){echo 'received_no_reads.png';} else {echo 'received_read.png';}
} else {
$post_read=db_fetch_array(db_querll("SELECT `read` FROM `kolhoz_mail` WHERE `id`='".($post['id']-1)."'"));
if(($post_read['read'] ?? 0)==0){echo 'sent_no_reads.png';} else {echo 'sent_read.png';}}
echo "' alt='o'><span>";
if($ank)echo on_k($ank['id'],$ank);
echo " ".($post['id_kont']==0?"Почтовый Сервис":($ank?"<a class='' href='?user=$ank[id]'>".nc($ank['id'],$ank)."</a>":"Удалённый игрок"))."</span> <span class='minor small'>(<span>".vremja($post['time'])."</span>)</span></div><div class='title'>".htmlspecialchars(cut_msg($post['msg']))."...</div><img width='16' height='16' src='images/mail/read.png' alt='o'> <a href='?mail&msg=$post[id]'>Читать</a></li></div>";
}
echo "<div>";
if($k_page>1)str("?mail".(isset($_GET['new'])?"&new":null)."".(isset($history)?"&history=$history[id]":null)."&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<br><div><ul><li><img width='16' height='16' src='images/icons/pencil.png' alt=''> <a href='?mail&new_msg'>Написать письмо</a></li>";
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_mail` WHERE `id_user` = '$ku[id]' AND `read` = '0'"),0)!=0)
echo "<li><img width='16' height='16' src='images/mail/read_mail.png' alt=''> <a href='?mail&read_all".csrf_q()."'>Отметить все как прочитанные</a></li>";
echo "<li><img width='16' height='16' src='images/icons/delete.png' alt=''> <a href='?mail&del_all'> Удалить все прочитанные</a></li>";
echo "</div><li class='ptm minor'><span class='title'>Внимание!</span> Сообщения хранятся в почте <span class='title'>".(int)app_config_get('MAIL_RETENTION_DAYS')." дней</span>, по истечении срока жизни сообщения <span class='title'>удаляются</span> автоматически.</li></ul></div>";
include_once 'inc/foot.php';
}
?>
