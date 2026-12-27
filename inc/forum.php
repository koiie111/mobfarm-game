<?php
// Эти страницы подключает диспетчер после проверки текущего игрока.
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
if(intval($_GET['forum'])!=NULL) $forum=db_row('SELECT * FROM `kolhoz_forum` WHERE `id` = ?', [intval($_GET['forum'])]);





include_once"inc/golos.php";

// Блокируем исходные объекты, чтобы одновременные просмотры и сбросы не теряли отметки.
$forumResetVisits = static function (array $forumIds, ?int $readerId): void {
    $ids = array_values(array_unique(array_filter(array_map('intval', $forumIds), static fn($id) => $id > 0)));
    if (!$ids) return;
    sort($ids);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    db_tx(static function () use ($ids, $readerId, $marks): void {
        $locked = db_run("SELECT id FROM kolhoz_forum WHERE id IN ($marks) ORDER BY id FOR UPDATE", $ids);
        if (!$locked instanceof \mysqli_result) throw new \RuntimeException('Не удалось заблокировать разделы форума.');
        $locked->free();
        if (db_exec("DELETE FROM kolhoz_forum_visit WHERE id_forum IN ($marks)", $ids) < 0) {
            throw new \RuntimeException('Не удалось сбросить отметки форума.');
        }
        if ($readerId !== null && db_exec("INSERT IGNORE INTO kolhoz_forum_visit (id_forum,id_user) SELECT id,? FROM kolhoz_forum WHERE id IN ($marks)", [$readerId, ...$ids]) < 0) {
            throw new \RuntimeException('Не удалось отметить автора на форуме.');
        }
    });
};



//////////ТЕМЫ


if(isset($forum) && $forum['type']=='tema')
{
$fk=db_fetch_array(db_query("SELECT * FROM `kolhoz_forum` WHERE `type` = 'komm' AND `mother` = '$forum[id]' ORDER BY `time` ASC LIMIT 1"));
$mother=db_fetch_array(db_query("SELECT * FROM `kolhoz_forum` WHERE `id` = '$forum[mother]'"));
if($mother['locked']==1 && $ku['status']<=0){header("Location:?forum"); exit;}
////////РЕДАКТИРОВАТЬ ТОПИК


if(isset($_GET['edit']) && can_moderate_forum($ku))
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
db_query("UPDATE `kolhoz_forum` SET `name` = ?, `msg` = ? WHERE `id` = '$forum[id]'", [(string)$name, (string)$msg]);
db_query("UPDATE `kolhoz_forum` SET `msg` = ? WHERE `id` = '$fk[id]'", [(string)$msg]);
$forumResetVisits([(int)$forum['id'], (int)$forum['mother']], (int)$ku['id']);
header("Location:?forum=$forum[id]");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?forum=$forum[id]&edit=ok' method='post'>".csrf_field()."<ul><li><label><div>Заголовок:</div><div><input type='text' class='wide' value='".hsc($forum['name'])."' name='name'></div></label></li><li><label><div>Сообщение:</div><div><textarea class='wide' rows='5' name='msg'>".hsc($forum['msg'])."</textarea></div></label></li><li><input type='submit' value='Сохранить'></li></ul></form></div>";
include_once 'inc/foot.php';
}




////////////


elseif(isset($_GET['lock']) && can_moderate_forum($ku))
{
csrf_check();
db_query("UPDATE `kolhoz_forum` SET `locked` = '".($forum['locked']==1?"0":"1")."' WHERE `id` = '$forum[id]'");
header("Location:?forum=$forum[id]"); exit;
}
elseif(isset($_GET['pin']) && can_moderate_forum($ku))
{
csrf_check();
db_query("UPDATE `kolhoz_forum` SET `pined` = '".($forum['pined']==1?"0":"1")."' WHERE `id` = '$forum[id]'");
header("Location:?forum=$forum[id]"); exit;
}
elseif(isset($_GET['del']) && can_moderate_forum($ku))
{
if($_GET['del']=='ok')
{
csrf_check();
db_query("delete from `kolhoz_forum` where `mother` = '$forum[id]' and `type` = 'komm'");
db_query("delete from `kolhoz_forum` where `id` = '$forum[id]' and `type` = 'tema'");
header("Location:?forum=$mother[id]"); exit;
}
else echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><div class="content block"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?forum='.$forum['id'].'&del=ok'.csrf_q().'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?forum='.$forum['id'].'"><span>
Нет, отказываюсь</span></a></li></ul></div>';
include_once 'inc/foot.php';
}
elseif(isset($_GET['del_komm']) && intval($_GET['del_komm'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `id` = ? AND `type` = 'komm' AND `id` != '$fk[id]'", [intval($_GET['del_komm'])]),0)!=0 && can_moderate_forum($ku))
{
csrf_check();
db_query("delete from `kolhoz_forum` where `mother` = '$forum[id]' and `type` = 'komm' and `id` = ?", [intval($_GET['del_komm'])]);
header("Location:?forum=$forum[id]"); exit;
}
else
{
echo "<div class='event'><h1><a href='?forum=$mother[id]'>".hsc($mother['name'])."</a> / ".hsc($forum['name'])."</h1></div>";
{
$otv=isset($_GET['otv']) && is_scalar($_GET['otv'])
    ? db_fetch_array(db_query("SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?", [(int)$_GET['otv']]))
    : false;
$otvu=$otv;
}
if(isset($ku['id']) && isset($_GET['add']) && $_GET['add']=='ok' && !isset($molchi)){
csrf_check();
$msg=antimat($_POST['msg'] ?? '');
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if($ku['level']<9)
{
$err=1;
err_game("Писать комментарии можно только с 10-го уровня.");
}

{
}
////=======================================================================================================///
if(!isset($err))
{
$uid=(int)$ku['id']; $replyId=is_array($otv ?? null) ? (int)$otv['id'] : 0;
$canPostLocked=can_moderate_forum($ku);
$forumReplyOnce=$_POST['once'] ?? null;
$posted=db_tx(static function () use ($uid,$replyId,$msg,$forum,$time,$forumResetVisits,$canPostLocked,$forumReplyOnce): bool {
    if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) throw new \RuntimeException('Не найден автор ответа');
    if (!action_token_consume_tx($uid, 'forum_reply:'.(int)$forum['id'], $forumReplyOnce)) return false;
    $ids=array_values(array_unique(array_filter([(int)$forum['id'],(int)$forum['mother']],static fn($id)=>$id>0))); sort($ids);
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $locked=db_run("SELECT `id`, `locked` FROM `kolhoz_forum` WHERE `id` IN ($marks) ORDER BY `id` FOR UPDATE",$ids);
    if (!($locked instanceof \mysqli_result)) throw new \RuntimeException('Не удалось заблокировать тему');
    $found=false; $topicLocked=false; $sectionLocked=false;
    while ($row=db_fetch_assoc($locked)) {
        if ((int)$row['id']===(int)$forum['id']) { $found=true; $topicLocked=(int)$row['locked']===1; }
        if ((int)$row['id']===(int)$forum['mother']) $sectionLocked=(int)$row['locked']===1;
    }
    if (!$found) throw new \RuntimeException('Тема не найдена');
    if (($topicLocked || $sectionLocked) && !$canPostLocked) return false;
    $n=db_exec("INSERT INTO `kolhoz_forum` SET `msg` = ?, `id_user` = ?, `type` = 'komm', `mother` = ?, `time` = ?, `otvet` = ?", [(string)$msg,$uid,(int)$forum['id'],$time,$replyId]);
    if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось сохранить ответ');
    wallet_add($uid,'rubies',10);
    if ($replyId>0) {
        $n=db_exec("INSERT INTO `jurnal` (`id_user`,`id_kont`,`gde`,`gde_id`,`time`) VALUES (?,?,'forum',?,?)", [$replyId,$uid,(int)$forum['id'],$time]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать уведомление');
    }
    $n=db_exec('UPDATE `kolhoz_forum` SET `time_obnov` = ? WHERE `id` = ?', [$time,(int)$forum['id']]);
    if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось обновить тему');
    $forumResetVisits($ids,$uid);
    if (mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось обновить отметки форума');
    wallet_add($uid,'money',10);
    $max=str_repeat('9',65);
    $n=db_exec('UPDATE `kolhoz_user` SET `forumpost` = CAST(`forumpost` AS DECIMAL(65,0)) + 1 WHERE `id` = ? AND CAST(`forumpost` AS DECIMAL(65,0)) < CAST(? AS DECIMAL(65,0))', [$uid,$max]);
    if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть ответ');
    return true;
});
if (!$posted) { if (http_response_code() !== 409) http_response_code(403); exit; }
header("Location:?forum=".$forum['id']."&page=end");
exit;
}
}
//======================================//
db_tx(static function () use ($forum, &$ku): void {
    $created = db_exec('INSERT IGNORE INTO kolhoz_forum_visit (id_forum,id_user) VALUES (?,?)', [(int)$forum['id'], (int)$ku['id']]);
    if ($created < 0) throw new \RuntimeException('Не удалось отметить просмотр темы.');
    if ($created === 1) {
        $rubiesp=1;
        $ku['rubies']=plus_rubies($rubiesp);
    }
});
//======================================//
echo "<div class='content'><div class='content block'>";
if(is_admin($ku))
{
echo"<a href='?forum=$forum[id]&golos'><div class='content block'>Доб. опрос</div></a>";
}
echo "<ul>";
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `type` = 'komm' AND `mother` = '$forum[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_forum` WHERE `type` = 'komm' AND `mother` = '$forum[id]' ORDER BY `time` ASC LIMIT $start, $set[p_str]");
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
$anku=$ank;
echo "<span class='small'><span>";
echo on_k($ank['id'],$author);
$otvet = $authors[(int)$post['otvet']] ?? null;


echo "<a class='' href='?user=$ank[id]'>".nc ($ank['id'],$author)."</a></span>";
if ($author && (int)($author['date_last'] ?? 0)>time()-700)
echo " ";
echo " <span class='minor'><span>".vremja($post['time'])."</span></span></span><br><span class='title'>".($otvet !== null?"".($ku['id']==$otvet['id']?"<span class='rare'>":null)."".hsc($otvet['nick'])."".($ku['id']==$otvet['id']?"</span>":null).", ":null)."".output_text($post['msg'], $ank['id'], $author, $smiles)."</span><div class='small'>".($fk['id']!=$post['id']?"".($forum['locked']==0?"".($ank['id']!=$ku['id']?"<a href='?forum=$forum[id]".(isset($_GET['page'])?"&page=".hsc((string)$page):null)."&otv=$ank[id]'>[ответить]</a>":null)."":null)."":null)."";
if(can_moderate_forum($ku) && $post['id']!=$fk['id'])echo " <a class='small minor' href='?forum=$forum[id]&del_komm=$post[id]".csrf_q()."'>[удалить]</a>";
echo "<br><br>";
//////ГОЛОСОВАНИЕ


$gol_ku = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]' AND `id_user` = '$ku[id]'"),0);
if (isset($_POST['okay']) && !empty($post['golos']) && (int)$gol_ku===0
    && is_string($_POST['poll_id'] ?? null) && ctype_digit($_POST['poll_id']) && (int)$_POST['poll_id']===(int)$post['golos']) {
    $choice=$_POST['golosa'] ?? '';
    if (!is_string($choice)) $choice='';
    $poll=db_row('SELECT var1,var2,var3,var4,var5 FROM golos WHERE id=?', [(int)$post['golos']]);
    if (in_array($choice,['var1','var2','var3','var4','var5'],true) && $poll!==null
        && trim((string)($poll[$choice] ?? ''))!=='' && (string)$poll[$choice]!=='0') {
        db_exec("INSERT INTO golos_var (id_user,id_golos,`$choice`) VALUES (?,?, '1')", [(int)$ku['id'],(int)$post['golos']]);
        $_SESSION['msg']="Голос принят";
        header("Location: ?forum=$forum[id]");
        exit;
    }
}
if(isset($post['golos']) && $gol_ku==0)
{
echo"<hr><form method='post'>".csrf_field()."<input type='hidden' name='poll_id' value='".(int)$post['golos']."'>";
$p_v=db_fetch_assoc(db_query("SELECT * FROM `golos` WHERE `id` = '$post[golos]'"));

echo"<div class='content block'>".output_text($p_v['name'])."</div>";
echo"<input type='radio' name='golosa' value='var1'>".output_text($p_v['var1'])."<br>";
echo"<input type='radio' name='golosa' value='var2'>".output_text($p_v['var2'])."<br>";
if($p_v['var3']!=='0')
{
echo"<input type='radio' name='golosa' value='var3'>".output_text($p_v['var3'])."<br>";
}
if($p_v['var4']!=='0')
{
echo"<input type='radio' name='golosa' value='var4'>".output_text($p_v['var4'])."<br>";
}
if($p_v['var5']!=='0')
{
echo"<input type='radio' name='golosa' value='var5'>".output_text($p_v['var5'])."<br>";
}
echo"<input type='submit' name='okay' value='Голосовать'></form><hr>";

}
elseif($post['golos']){

$var1 = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]'  AND `var1` = '1'"),0);
$var2 = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]'  AND `var2` = '1'"),0);
$var3 = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]'  AND `var3` = '1'"),0);
$var4 = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]'  AND `var4` = '1'"),0);
$var5 = db_result(db_query("SELECT COUNT(*) FROM `golos_var` WHERE `id_golos` = '$post[golos]'  AND `var5` = '1'"),0);

$summa=$var1+$var2+$var3+$var4+$var5;
$pr_var1=($var1/max(1,$summa))*100;
$pr_var2=($var2/max(1,$summa))*100;
$pr_var3=($var3/max(1,$summa))*100;
$pr_var4=($var4/max(1,$summa))*100;
$pr_var5=($var5/max(1,$summa))*100;
$barek=db_fetch_assoc(db_query("SELECT * FROM `golos` WHERE `id` = '$post[golos]'"));
echo"<hr><div class='content block'>".output_text($barek['name'])."</div>";
echo"".output_text($barek['var1'])." $var1/".round($pr_var1)."%<hr size='4' color='blue' align='left' width='".round($pr_var1)."%'>";
echo"".output_text($barek['var2'])." $var2/".round($pr_var2)."%<hr size='4' color='blue' align='left' width='".round($pr_var2)."%'>";
if($barek['var3']!=='0')
{
echo"".output_text($barek['var3'])." $var3/".round($pr_var3)."%<hr size='4' color='blue' align='left' width='".round($pr_var3)."%'>";
}
if($barek['var4']!=='0')
{
echo"".output_text($barek['var4'])." $var4/".round($pr_var4)."%<hr size='4' color='blue' align='left' width='".round($pr_var4)."%'>";
}
if($barek['var5']!=='0')
{
echo"".output_text($barek['var5'])." $var5/".round($pr_var5)."%<hr size='4' color='blue' align='left' width='".round($pr_var5)."%'>";
}
echo"<hr>";
}
}
if(!empty($ban['id']))
{
echo "<ul class='pt'>
<div>
<li class='major'><span>".($ban['izg']==1?'Изгнание':"Обет Молчания до ".vremja($ban['time']))."</span>, выдал".($us_ban['pol']==0?'a':null)." <span>";
echo on_k($us_ban['id']);
echo "<a href='?user=$us_ban[id]'>".nc($us_ban['id'])."</a></span><span>, (".output_text($ban['msg']).")</span></li></div></ul>";
}
else
{
if($ku['level']>=9)
{
$for_net=1;
if ($k_page>1){str("?forum=$forum[id]&",$k_page,$page); echo"<br>";} // Вывод страниц
$forumReplyField='';
if ($forum['locked']==0 || can_moderate_forum($ku)) {
    $forumReplyPageToken=action_token_issue((int)$ku['id'], 'forum_reply:'.(int)$forum['id']);
    $forumReplyField='<input type="hidden" name="once" value="'.$forumReplyPageToken.'">';
}
if($forum['locked']==0)
{echo "<form action='?forum=$forum[id]".(is_array($otv)?"&otv=$otv[id]":null)."&add=ok' method='post'>".csrf_field().$forumReplyField."<ul><li><label><div>Сообщение".(is_array($otv)?" для ".hsc($otvu['nick'])."":null)."</div><div><textarea class='wide' rows='5' name='msg'></textarea></div></label></li><li><input type='submit' value='Написать'></li></ul></form>";
}else{
echo "<div class='pt minor'>".($ku['status']==0?"Тема закрыта.":"Тема закрыта, но ваша должность позволяет вам писать.")."</div>";
if(can_moderate_forum($ku))echo "<form action='?forum=$forum[id]&add=ok".(is_array($otv)?"&otv=$otv[id]":null)."' method='post'>".csrf_field().$forumReplyField."<ul><li><label><div>Сообщение".(is_array($otv)?" для ".hsc($otvu['nick'])."":null)."</div><div><textarea class='wide' rows='5' name='msg'></textarea></div></label></li><li><input type='submit' value='Написать'></li></ul></form>";
}
}
else
{
$for_net=1;
if ($k_page>1){str("?forum=$forum[id]&",$k_page,$page);} // Вывод страниц
}
}
if($for_net!=1){
if ($k_page>1)str("?forum=$forum[id]&",$k_page,$page); // Вывод страниц
}
echo "</ul>";
echo "<ul class='pt'>";
{
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_close.png'> <a href='?forum=$forum[id]&lock".csrf_q()."'><span>".($forum['locked']==0?"За":"От")."крыть</span></a></li>";
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_pin.png'> <a href='?forum=$forum[id]&pin".csrf_q()."'><span>".($forum['pined']==0?"При":"От")."крепить</span></a></li>";
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_move.png'> <a href='?forum=$forum[id]&moderate".(!isset($_GET['replace'])?"&replace":null)."'>Перенести</a><br></li>";
if(isset($_GET['replace']))
{
if($_GET['replace']=='ok' && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `id` = ? AND `type` = 'razdel'", [intval($_POST['forum'])]),0)!=0)
{
db_query("UPDATE `kolhoz_forum` SET `mother` = ? WHERE `id` = '$forum[id]'", [intval($_POST['forum'])]);
header("Location:?forum=$forum[id]"); exit;
}
echo "<li>";
echo "<form method='post' action='?forum=$forum[id]&moderate&replace=ok'>".csrf_field()."<div>Перенос топика \"<span>".hsc($forum['name'])."</span>\"</div><label>Новый раздел<br>";
echo "<select name='forum'>";
$q=db_query("SELECT * FROM `kolhoz_forum` WHERE `id` != '$mother[id]' AND `type` = 'razdel'");
while($post=db_fetch_array($q))
{
echo "<option value='$post[id]'>".hsc($post['name'])."</option>";
}
echo "</label><br><input type='submit' value='Перенести'></form></li>";
}
}
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/delete.png'> <a href='?forum=$forum[id]&del'>Удалить</a></li>";
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_edit.png'> <a href='?forum=$forum[id]&edit'>Изменить</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
}
elseif(isset($forum) && $forum['type']=='razdel' && ($forum['locked']==1 && can_moderate_forum($ku) || $forum['locked']==0))
{
if(isset($_GET['add']) && !isset($molchi) && $ku['level']>=10 && ($forum['admod']==1 && can_moderate_forum($ku) || $forum['admod']==0))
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
db_query("INSERT INTO `kolhoz_forum` SET `name` = ?, `msg` = ?, `id_user` = '$ku[id]', `type` = 'tema', `mother` = '$forum[id]', `time` = '$time', `time_obnov` = '$time'", [(string)$name, (string)$msg]);
$id=db_insert_id();
db_query("INSERT INTO `kolhoz_forum` SET `msg` = ?, `id_user` = '$ku[id]', `type` = 'komm', `mother` = '$id', `time` = '$time'", [(string)$msg]);
$forumResetVisits([(int)$forum['id']], null);
header("Location:?forum=$id");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?forum=$forum[id]&add=ok' method='post'>".csrf_field()."<ul><li><label><div>Заголовок:</div><div><input type='text' class='wide' value='' name='name'></div></label></li><li><label><div>Сообщение:</div><div><textarea class='wide' rows='5' name='msg'></textarea></div></label></li><li><input type='submit' value='Написать'></li></ul></form></div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['edit']) && can_moderate_forum($ku))
{
echo '<div class="event"><h1>Редактирование раздела</h1></div>';
if($_GET['edit']=='ok')
{
$name=$_POST['name'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if(!isset($err))
{
if($_POST['admod']==1)$admod=1;else $admod=0;
if($_POST['locked']==1)$locked=1;else $locked=0;
db_query("UPDATE `kolhoz_forum` SET `name` = ?, `admod` = '$admod', `locked` = '$locked' WHERE `id` = '$forum[id]'", [(string)$name]);
header("Location:?forum=$forum[id]");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?forum=$forum[id]&edit=ok' method='post'>".csrf_field()."<ul><li><label><div>Название:</div><div><input type='text' class='wide' value='".hsc($forum['name'])."' name='name'></div></label></li>";
echo "<input type='checkbox' name='admod' value='1'".($forum['admod']==1?" checked='checked'":null)."> <span>Создает топики только администрация</span><br/>";
echo "<input type='checkbox' name='locked' value='1'".($forum['locked']==1?" checked='checked'":null)."> <span>Давать доступ только администрации</span><br/>";
echo "<li><input type='submit' value='Сохранить'></li></ul></form></div>";
include_once 'inc/foot.php';
}
elseif(isset($_GET['del']) && can_moderate_forum($ku))
{
if($_GET['del']=='ok')
{
csrf_check();
$q=db_query("SELECT * FROM `kolhoz_forum` WHERE `mother` = '$forum[id]' AND `type` = 'tema'");
while($post=db_fetch_array($q))
{
db_query("delete from `kolhoz_forum` where `mother` = '$post[id]' and `type` = 'komm'");
db_query("delete from `kolhoz_forum` where `id` = '$post[id]'");
}
$links = db_query("SELECT * FROM `kolhoz_forum` WHERE `type` = 'razdel' AND `pos` > '$forum[pos]' ORDER BY `pos` ASC");
while ($p = db_fetch_array($links))
{
db_query("UPDATE `kolhoz_forum` SET `pos` = '".($p['pos']-1)."' WHERE `id` = '$p[id]' LIMIT 1");
}
db_query("delete from `kolhoz_forum` where `id` = '$forum[id]' and `type` = 'razdel'");
header("Location:?forum"); exit;
}
else echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><div class="content block"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?forum='.$forum['id'].'&del=ok'.csrf_q().'"><span>
Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?forum='.$forum['id'].'"><span>
Нет, отказываюсь</span></a></li></ul></div>';
include_once 'inc/foot.php';
}
else
{
echo "<div class='event'><h1><a href='?forum'>Форум</a> / ".hsc($forum['name'])."</h1></div>";
echo '<div class="content"><div class="content block"><ul>';
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `type` = 'tema' AND `mother` = '$forum[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT f.*, (v.id_user IS NOT NULL) AS visit_iden FROM `kolhoz_forum` f
LEFT JOIN `kolhoz_forum_visit` v ON v.id_forum=f.id AND v.id_user=?
WHERE f.`type` = 'tema' AND f.`mother` = ? ORDER BY f.`pined` DESC, f.`time_obnov` DESC LIMIT $start, $set[p_str]", [(int)$ku['id'], (int)$forum['id']]);

//======================================//
if (isset($_GET['proshit'])) csrf_check();
if (db_exec('INSERT IGNORE INTO kolhoz_forum_visit (id_forum,id_user) VALUES (?,?)', [(int)$forum['id'], (int)$ku['id']]) < 0) {
    throw new \RuntimeException('Не удалось отметить просмотр раздела.');
}
//======================================//

if(isset($_GET['proshit'])){
if(db_exec("INSERT IGNORE INTO kolhoz_forum_visit (id_forum,id_user)
    SELECT id,? FROM kolhoz_forum WHERE mother=? AND type='tema'", [(int)$ku['id'], (int)$forum['id']])<0) {
    throw new \RuntimeException('Не удалось отметить темы прочитанными.');
}
header("Location:?forum=".$forum['id'].""); exit;
}


while($post=db_fetch_array($q))
{
$visit_iden=(int)$post['visit_iden'];

echo "<li><div>";
if($visit_iden!=1){echo"<img width='16' height='16' src='images/icons/forum_topic_new.png' alt='x' title='x'>";
} else {
if($post['locked']==1){echo"<img width='16' height='16' src='images/icons/forum_topic_closed.png' alt='x' title='x'>";
} else {
echo"<img width='16' height='16' src='images/icons/forum_topic.png' alt='*' title='*'>";
}
}

echo" ".($post['pined']>0?"<b>":null)."".($visit_iden!=1?"<a href='?forum=$post[id]&page=end'>":"<a href='?forum=$post[id]'>")."<span>".hsc($post['name'])."</span></a>".($post['pined']>0?"</b>":null)."";
echo'</div></li>';
}
if ($k_page>1)str("?forum=$forum[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "<ul class='pt'>";
echo "<li></li><br>";
if(!empty($ban['id']))
{
echo "<ul class='pt'>
<div>
<li class='major'><span>".($ban['izg']==1?'Изгнание':"Обет Молчания до ".vremja($ban['time']))."</span>, выдал".($us_ban['pol']==0?'a':null)." <span>";
echo on_k($us_ban['id']);
echo "<a href='?user=$us_ban[id]'>".nc($us_ban['id'])."</a></span><span>, (".output_text($ban['msg']).")</span></li></div></ul>";
}
elseif($ku['level']>=10 && ($forum['admod']==1 && can_moderate_forum($ku) || $forum['admod']==0))echo "<li><img width='16' height='16' src='images/icons/forum_topic.png' alt='*' title='*'> <a href='?forum=$forum[id]&add'>Создать топик</a></li>";
echo "<li><img width='16' height='16' src='images/icons/tick.png' alt='*' title='*'> <a href='?forum=".$forum['id']."&proshit".csrf_q()."'>Отметить все как прочитанное</a></li>";
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/delete.png'> <a href='?forum=$forum[id]&del'>Удалить</a></li>";
if(can_moderate_forum($ku))echo "<li><img alt='o' width='16' height='16' src='images/icons/forum_edit.png'> <a href='?forum=$forum[id]&edit'>Изменить название</a></li>";
echo "</ul></div>";
include_once 'inc/foot.php';
}
}
else
{
if(isset($_GET['add']) && can_moderate_forum($ku))
{
echo '<div class="event"><h1>Создание раздела</h1></div>';
if($_GET['add']=='ok')
{
$name=$_POST['name'];
if($name==NULL)
{
echo err_game("Слишком короткое название");
$err=1;
}
if(!isset($err))
{
if($_POST['admod']==1)$admod=1;else $admod=0;
$pos=db_result(db_query("SELECT MAX(`pos`) FROM `kolhoz_forum` WHERE `type` = 'razdel'"), 0)+1;
db_query("INSERT INTO `kolhoz_forum` SET `name` = ?, `id_user` = '$ku[id]', `type` = 'razdel', `mother` = '0', `time` = '$time', `admod` = '$admod', `pos` = '$pos', `locked` = '".($_POST['locked']==1?"1":"0")."'", [(string)$name]);
header("Location:?forum");
exit;
}
}
echo '<div class="content"><div class="content block">';
echo "<form action='?forum&add=ok' method='post'>".csrf_field()."<ul><li><label><div>Название:</div><div><input type='text' class='wide' value='' name='name'></div></label></li>";
echo "<input type='checkbox' name='admod' value='1'> <span>Создает топики только администрация</span><br/>";
echo "<input type='checkbox' name='locked' value='1'> <span>Давать доступ только администрации</span><br/>";
echo "<li><input type='submit' value='Создать'></li></ul></form></div>";
include_once 'inc/foot.php';
}
else
{
if (isset($_GET['up']) && can_moderate_forum($ku))
{
csrf_check();
$up=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_forum` WHERE `id` = ? AND `type` = 'razdel' LIMIT 1", [intval($_GET['up'])]));
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `pos` < '$up[pos]' AND `type` = 'razdel' LIMIT 1"),0)!=0)
{
db_query("UPDATE `kolhoz_forum` SET `pos` = '".($up['pos'])."' WHERE `pos` = '".($up['pos']-1)."' AND `type` = 'razdel' LIMIT 1");
db_query("UPDATE `kolhoz_forum` SET `pos` = '".($up['pos']-1)."' WHERE `id` = ? AND `type` = 'razdel' LIMIT 1", [intval($_GET['up'])]);
}
}
elseif (isset($_GET['down']) && can_moderate_forum($ku))
{
csrf_check();
$down=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_forum` WHERE `id` = ? AND `type` = 'razdel' LIMIT 1", [intval($_GET['down'])]));
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `pos` > '$down[pos]' AND `type` = 'razdel' LIMIT 1"),0)!=0)
{
db_query("UPDATE `kolhoz_forum` SET `pos` = '".($down['pos'])."' WHERE `pos` = '".($down['pos']+1)."' AND `type` = 'razdel' LIMIT 1");
db_query("UPDATE `kolhoz_forum` SET `pos` = '".($down['pos']+1)."' WHERE `id` = ? AND `type` = 'razdel' LIMIT 1", [intval($_GET['down'])]);
}
}


echo '<div class="event"><h1>Форум</h1></div>';
echo '<div class="content"><div class="content block"><ul>';
$q=db_query("SELECT f.*, (v.id_user IS NOT NULL) AS visit_iden FROM `kolhoz_forum` f
LEFT JOIN `kolhoz_forum_visit` v ON v.id_forum=f.id AND v.id_user=?
WHERE".($ku['status']==0?" f.`locked` = '0' AND":null)." f.`type` = 'razdel' ORDER BY f.`pos` ASC", [(int)$ku['id']]);
while($post=db_fetch_array($q))
{
$visit_iden=(int)$post['visit_iden'];

echo "<li>";
if($visit_iden!=1){echo"<img width='16' height='16' src='images/icons/forum_new.png' alt='*' title='*'>";} else {echo"<img width='16' height='16' src='images/icons/forumm.png' alt='*' title='*'>";}
echo " <a href='?forum=$post[id]'><span>".hsc($post['name'])."</span></a>";
if(isset($_GET['moderate']))echo "<a href='?forum&moderate&up=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/up.png' alt='o'></a> <a href='?forum&moderate&down=$post[id]".csrf_q()."'><img width='16' height='16' src='images/icons/down.png' alt='o'></a>";
echo "</li>";
}
echo "</ul>";

if(can_moderate_forum($ku))echo "<li><img width='16' height='16' src='images/icons/moderate.png' alt='o'> <a href='?forum".(!isset($_GET['moderate'])?"&moderate":null)."'>Управление</a></li><li><img width='16' height='16' src='images/icons/forum.png' alt='*' title='*'> <a href='?forum&add'>Создать раздел</a></li>";
echo "</div>";
{
}
include_once 'inc/foot.php';
}
}
?>
