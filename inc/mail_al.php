<?php 
require_admin();
if (isset($_GET['mail_al_submit'])) csrf_check();
if($ku['public_mail']>=time()){

if(($_COOKIE['mail_al'] ?? '')==''){
$mail_al = db_fetch_array(db_querll("SELECT * FROM kolhoz_user WHERE id='".$ku['id']."'"));
} else {
$mail_prov = intval($_COOKIE['mail_al']);
$mail_cook = db_fetch_array(db_querll("SELECT * FROM kolhoz_user WHERE id='".$mail_prov."'"));
if($ku['id']!=1 && $ku['id']!=1){
if($mail_cook && ($mail_cook['status']>=3 || $mail_cook['mail_not_shit']>=time())){
$mail_prov = $ku['id'];
}
}
$mail_al = db_fetch_array(db_querll("SELECT * FROM kolhoz_user WHERE id='".$mail_prov."'"));
if (!$mail_al && isset($ku)) $mail_al=$ku;
}

if((isset($_POST['mail_al_submit']))||(isset($_GET['mail_al_submit']))){
$mail_id_dostup=0;
if(($_POST['mail_al_id'] ?? '')==''){$mail_al_id=intval($_GET['mail_al_submit'] ?? 0);}else{$mail_al_id=intval($_POST['mail_al_id']);}
$mail_cook = db_fetch_array(db_querll("SELECT * FROM kolhoz_user WHERE id='".$mail_al_id."'"));
if($ku['id']!=1 && $ku['id']!=1){
if($mail_cook && $mail_cook['status']>0){
err_game('Нельзя читать почту Администрации.');
$mail_id_dostup = 1;
}
if($mail_cook && $mail_cook['mail_not_shit']>=time()){
err_game('У данного пользователя стоит защита почты.');
$mail_id_dostup = 1;
}
}
if(!$mail_cook){
err_game('Пользователя с таким ID не существует.');
$mail_id_dostup = 1;
}
if($mail_id_dostup == 0){
setcookie("mail_al",$mail_al_id,time()+21600);
header("Location:?mail_al"); exit;
}
}

echo "<div class='event'><h1><a href='?mail_al'>Почта пользователей</a></h1></div>";
$mail_new_id=db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_mail` WHERE `id_user` = '$mail_al[id]' AND `read` = '0'"),0);
?>
<div class="content"><div class="block">
<form method="post" action="?mail_al"><?php echo csrf_field(); ?>
Опция будет открыта: <span class='title'><?php  echo time_left($ku['public_mail']-$time); ?></span><br/>
Почта пользователя <a href="?user=<?php  echo $mail_al['id']; ?>" target='_blank'><font color='#FBD101'><?php  echo hsc($mail_al['nick']); ?></font></a><?php  if($mail_new_id>=1){echo"<font color='red'>+".$mail_new_id."</font>";} ?> | ID:<input type="text" name="mail_al_id" size="5" value="<?php  echo $mail_al['id']; ?>">
<input type="submit" name="mail_al_submit" value="ok">
</form>
</div></div>
<?php 

function cut_msg($text)
{
mb_internal_encoding("UTF-8");
$text = mb_substr($text, 0, 16);
return str_replace('','',$text);
}

if(isset($_GET['msg']) && intval($_GET['msg'])!=NULL && ($msg=db_row('SELECT * FROM `kolhoz_mail` WHERE `id` = ? AND `id_user` = ? LIMIT 1', [intval($_GET['msg']), (int)$mail_al['id']])))
{
$ank=player_display_row($msg['id_kont']);
$anku=$ank;
echo '<div class="content"><div class="block">';
echo "<ul><li><span class='minor'>".($msg['type']=='to'?"От":"Кому").":</span> <span>";
if($ank)echo on_k($ank['id'],$ank);
echo " ".($msg['id_kont']==0?"Почта":($ank?"<a class='' href='?user=$ank[id]'>".nc($ank['id'],$ank)."</a>":"Удалённый игрок"))."</span></li><li><div class='title'><p>".output_text($msg['msg'], ($msg['type']=='to'?(int)$msg['id_kont']:$mail_al['id']),($msg['type']=='to'?$ank:$mail_al))."</p></div></li><li class='small minor'><span>".vremja($msg['time'])."</span></li><br/>".($ank?" <img width='16' height='16' src='images/icons/mail_filter_all.png' alt='o'> <a href='?mail_al&history=$ank[id]'>Переписка</a>":"")."</ul></div>";
include_once 'inc/foot.php';
} 
else 
{
if(isset($_GET['history']) && intval($_GET['history'])!=NULL && ($history=db_row("SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['history'])])))
{
$historyu=$history;
}
echo '<div class="content"><div class="block">';
echo "<ul>";
if(!isset($history))echo "<li class='minor pb'><img width='16' height='16' src='images/icons/mail_filter.png' alt='o'> ".(isset($_GET['new'])?"<a href='?mail_al'>":null)."<span>Все</span>".(isset($_GET['new'])?"</a>":null)." | ".(!isset($_GET['new'])?"<a href='?mail_al&new'>":null)."<span>Новые</span>".(!isset($_GET['new'])?"</a>":null)."</li>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_mail` WHERE ".(isset($history)?"`id_kont` = '$history[id]' AND `id_user` = '$mail_al[id]'":"".(isset($_GET['new'])?"`read` = '0' AND ":null)."`id_user` = '$mail_al[id]'").""),0);
if ($k_post==0)
{
echo "".(isset($history)?"Нету переписки с ".hsc($historyu['nick'])."":"Список пуст...")."";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_mail` WHERE ".(isset($history)?"`id_kont` = '$history[id]' AND `id_user` = '$mail_al[id]'":"".(isset($_GET['new'])?"`read` = '0' AND ":null)."`id_user` = '$mail_al[id]'")." ORDER BY `time` DESC LIMIT $start, $set[p_str]");
require_once __DIR__ . '/lib/message_authors.php';
$messages=[];
while($post=db_fetch_array($q)) $messages[]=$post;
$authors=message_author_rows($messages,['id_kont']);
foreach($messages as $post)
{
$ank=$authors[(int)$post['id_kont']] ?? false;
$anku=$ank;
echo "<li class='pb'><div><img width='20' height='20' src='images/mail/";
if($post['type']=='to'){
if($post['read']==0){echo 'received_no_reads.png';} else {echo 'received_read.png';}
} else {
$post_read=db_fetch_array(db_querll("SELECT `read` FROM `kolhoz_mail` WHERE `id`='".($post['id']-1)."'"));
if(($post_read['read'] ?? 0)==0){echo 'sent_no_reads.png';} else {echo 'sent_read.png';}
}
echo "' alt='o'><span>";
if($ank)echo on_k($ank['id'],$ank);
echo " ".($post['id_kont']==0?"Почтовый Сервис":($ank?"<a class='' href='?user=$ank[id]'>".nc($ank['id'],$ank)."</a>":"Удалённый игрок"))."</span> <span class='minor small'>(<span>".vremja($post['time'])."</span>)</span></div><div class='title'>".htmlspecialchars(cut_msg($post['msg']))."...</div><img width='16' height='16' src='images/icons/arrow.png' alt='o'> <a href='?mail_al&msg=$post[id]'>читать</a></li>";
}
if($k_page>1)str("?mail_al".(isset($_GET['new'])?"&new":null)."".(isset($history)?"&history=$history[id]":null)."&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<li class='ptm minor'><span class='title'>Внимание!</span> Сообщения хранятся в почте <span class='title'>".(int)app_config_get('MAIL_RETENTION_DAYS')." дней</span>, по истечении срока жизни сообщения <span class='title'>удаляются</span> автоматически.</li></ul></div></div>";
include_once 'inc/foot.php';
}
} else {
header("location:?myfarm"); exit;
}
?>