<?php 
if (!isset($ct['id'], $ku['id'])) { http_response_code(404); return; }
if(isset($mc,$mcu) && $mc['id']==$ct['id'])
{
if(isset($_GET['leave_ct']))
{
require_once __DIR__.'/lib/collective_council.php';
if($mcu['status']==1)echo err_game("Председатель не может покинуть свой колхоз.");
elseif($ku['rubies']<1000)echo err_game("Чтобы выйти из колхоза, нужно заплатить 1000 рубинов. У вас не хватает рубинов.");
else
{
if(isset($_GET['ok']))
{
csrf_check();
$left=db_tx(static function () use ($ku, $ct, $time): bool {
    if (!collective_council_authorize((int)$ku['id'], (int)$ct['id'], 'leave', $_GET['once'] ?? null, false)) return false;
    if (!wallet_spend((int)$ku['id'], 'rubies', 1000)) return false;
    if (db_exec('DELETE FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? AND `status` != \'1\'', [$ku['id'], $ct['id']]) !== 1) return false;
    if (db_exec('DELETE FROM `kolhoz_collective_rating_gos` WHERE `id_user` = ?', [$ku['id']]) < 0) return false;
    if (db_val("SHOW TABLES LIKE 'kolhoz_collective_rubies'") !== null && db_exec('DELETE FROM `kolhoz_collective_rubies` WHERE `id_user` = ?', [$ku['id']]) < 0) return false;
    if (db_exec("INSERT INTO `kolhoz_collective_history` (`id_user`, `id_collective`, `time`, `type`, `dei`) VALUES (?, ?, ?, 'out', 'user')", [$ku['id'], $ct['id'], $time]) !== 1) return false;
    return db_exec("UPDATE `kolhoz_user` SET `time_shmel` = '0', `time_yastreb` = '0', `time_drakon` = '0' WHERE `id` = ?", [$ku['id']]) >= 0;
});
if (http_response_code() === 409) exit;
if ($left) {
header("Location:?collective=$ct[id]");
exit;
}
wallet_refresh($ku);
echo err_game("Не удалось покинуть колхоз.");
}
else
{
echo'<div class="block"><span class="title">Уйти из колхоза стоит 1000 рубинов</span></div>';
echo podtv("?collective=$ct[id]&selsovet&leave_ct&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'], "council:$ct[id]:leave"),"?collective=$ct[id]&selsovet");
include_once 'inc/foot.php';
}
}
}
}
echo "<div class='event'><h1><a
href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Сельсовет</h1></div>
<div class='content'>
<div class='block'>";
if(isset($mc,$mcu) && $mc['id']==$ct['id'])
{
if(isset($_GET['del_komm']) && intval($_GET['del_komm'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_chat` WHERE `id` = ? AND `id_collective` = '$ct[id]'", [intval($_GET['del_komm'])]),0)!=0 && $mcu['status']<=3)
{
csrf_check();
db_query("delete from `kolhoz_collective_chat` where `id` = ?", [intval($_GET['del_komm'])]);
}
if(isset($_GET['otv']) && intval($_GET['otv'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_user` WHERE `id_user` = ?", [intval($_GET['otv'])]),0)!=0 && intval($_GET['otv'])!=$ku['id'])
{
$otv=db_fetch_array(db_query("SELECT `id`, `nick` FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['otv'])]));
$otvu=$otv;
}

echo "<div><img alt='' width='16' height='16' src='images/icons/refresh.png'> <a href='?collective=$ct[id]&selsovet&reflesh=".random_int(99999,99999999)."'>Обновить</a> <img alt='' width='16' height='16' src='images/icons/pencil.png'> <a href='?collective=$ct[id]&selsovet".(!isset($_GET['write'])?"&write":null)."'>Написать</a></div>";
if(isset($_POST['msg']) && isset($_GET['add']) && $_GET['add']=='ok' && isset($_GET['write']) && !isset($molchi))
{
$msg=$_POST['msg'];
if($msg==NULL)
{
echo err_game("Слишком короткое сообщение");
$err=1;
}
if(!isset($err))
{
db_query("INSERT INTO `kolhoz_collective_chat` SET `msg` = '".my_esc($msg)."', `id_user` = '$ku[id]', `time` = '$time', `id_collective` = '$ct[id]'".(isset($otv)?", `otvet` = '$otv[id]'":null)."");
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
else echo "<div><form action='?collective=$ct[id]&selsovet&write=yes&add=ok".(isset($otv)?"&otv=$otv[id]":null)."' method='post'>".csrf_field()."<label>Сообщение".(isset($otv)?" для ".hsc($otvu['nick'])."":null).":<br><textarea class='wide' rows='2' name='msg'></textarea></label><br><input type='submit' value='Отправить'></form></div>";
}
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_chat` WHERE `id_collective` = '$ct[id]'"),0);
if ($k_post==0)
{
echo "";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_collective_chat` WHERE `id_collective` = ? ORDER BY `time` DESC LIMIT $start, 10", [(int)$ct['id']]);
require_once __DIR__ . '/lib/message_authors.php';
$councilMessages=[];
while($post=db_fetch_array($q)) $councilMessages[]=$post;
$councilAuthors=message_author_rows($councilMessages);
foreach($councilMessages as $post)
{
$ank=$councilAuthors[(int)$post['id_user']] ?? null;
if (!$ank) continue;
unset($otvet, $otvetu);
if($post['otvet']!=0 && ($replyUser=$councilAuthors[(int)$post['otvet']] ?? null))
{
$otvet=$replyUser;
$otvetu=$otvet;
}
echo "<li class='pt'><div><span>";
echo on_k($ank['id'], $ank);
echo " <a class='' href='?user=$ank[id]'><span>".nc($ank['id'], $ank)."</span></a></span> <span class='minor small'> <span>".vremja($post['time'])."</span></span></div><div class='title'><p>".(isset($otvet)?"".($ku['id']==$otvet['id']?"<span class='rare'>":null)."".hsc($otvetu['nick'])."".($ku['id']==$otvet['id']?"</span>":null).", ":null)."".output_text($post['msg'], $ank['id'], $ank)."</p></div><div>".($ank['id']!=$ku['id']?"<a class='small minor' href='?collective=$ct[id]&selsovet&otv=$ank[id]&write'>[ответить]</a>":null)."";
if($mcu['status']<=3)echo " <a class='small minor' href='?collective=$ct[id]&selsovet&del_komm=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div></li>";
}
if ($k_page>1)str("?collective=$ct[id]&selsovet&",$k_page,$page); // Вывод страниц
echo "</ul>";




echo "<br><div><img width='16' height='16' src='images/icons/smiles.png' alt='o'> <a href='?smiles'>Смайлы</a></div>";
echo "<div><img width='16' height='16' src='images/icons/forum.png' alt='o'>
<a href='?collective=$ct[id]&club'>Дом культуры</a></div>";
}
echo "<h3>Участники</h3>";
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_user` WHERE `id_collective` = '$ct[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$num=($page-1)*$set['p_str'];
$q=db_query("SELECT c.`status` AS `member_status`, u.`id`, u.`nick`, u.`date_last`, u.`color_nick`, u.`plat_rol_time`, u.`plat_rol`, u.`status`, u.`pol`, u.`level`, u.`iconka`, u.`tehnika` FROM `kolhoz_collective_user` c LEFT JOIN `kolhoz_user` u ON u.`id` = c.`id_user` WHERE c.`id_collective` = ? ORDER BY c.`status` ASC LIMIT $start, 10", [(int)$ct['id']]);
echo "<ul>";
while($post=db_fetch_array($q))
{
$num++;
$uk=$post;
$post['status']=$post['member_status'];
$uuk=$uk;
if($uuk['pol']==1)$post['status_name']='колхозник';else $post['status_name']='колхозница';
if($post['status']==1)$post['status_name']='председатель';
elseif($post['status']==2)$post['status_name']='зампред';
elseif($post['status']==3)$post['status_name']='агроном';
elseif($post['status']==4)$post['status_name']=($uuk['pol']==1?'бригадир':'хозяйка');
elseif($post['status']==5)$post['status_name']='староста';
elseif($post['status']==6)$post['status_name']=($uuk['pol']==1?'механизатор':'товаровед');
echo "<li><span>";
echo on_k($uk['id'], $uk);
echo " <a class='' href='?user=$uk[id]'>".nc($uk['id'], $uk)."</a></span>  <span class='minor'><span>$post[status_name]</span>, <span>$uk[level]</span>, <span>$uk[tehnika]</span></span></li>";
}
echo "</ul>";
if ($k_page>1)str("?collective=$ct[id]&selsovet&",$k_page,$page); // Вывод страниц
?>


<div class='small minor ptm'>Рядом с именем - должность, уровень, механизация.</div>
<ul class='ptm'>
<li><img width='16' height='16' src='images/icons/rating.png' alt='o'> <a href='?collective=<?php  echo $ct['id'];?>&selsovet&rating'>Рейтинг</a></li>
<li><img width='16' height='16' src='images/icons/work_log.png' alt='o'> <a href='?collective=<?php  echo $ct['id'];?>&selsovet&history'>История</a></li>
<?php 
if(isset($mc) && $ct['id']==$mc['id'])echo "<li><img width='16' height='16' src='images/icons/favorite.png' alt='o'> <a href='?collective=$ct[id]&selsovet&enlarge'>Расширить</a></li>";
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)echo "<li><img width='16' height='16' src='images/icons/rename.png' alt='o'> <a href='?collective=$ct[id]&selsovet&rename'>Переименовать</a></li>";
?>
</ul>
<?php 
if(isset($mc,$mcu) && $mc['id']==$ct['id'])
{
echo "<div class='pt'><img alt='o' width='16' height='16' src='images/icons/leave.png'> <a href='?collective=$ct[id]&selsovet&leave_ct'>Покинуть колхоз</a><br/></div>
<div class='pt'><span class='minor'>Внимание! Все бонусы вертолетов исчезнут при выходе из колхоза.</span></div>";
}
?>
</div>
<?php  include_once 'inc/foot.php';?>