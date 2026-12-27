<?php
require_once __DIR__ . '/lib/flash.php';

$t = microtime(1);

flash_render($_SESSION, 'harvest', 'harvest');

flash_render($_SESSION, 'rating', 'ratingg');

if(isset($_SESSION['mon'])){
mon($_SESSION['mon']);
unset($_SESSION['mon']);
}

if($ku['arena2']<$ku['arena2max'] && $ku['arena2time']<=$time)
{
db_query("UPDATE kolhoz_user SET arena2time = '".($time+300)."' WHERE id = '$ku[id]'");
db_query("UPDATE kolhoz_user SET arena2 = '".($ku['arena2']+10)."' WHERE id = '$ku[id]'");
}

if(isset($_SESSION['km'])){
km($_SESSION['km']);
unset($_SESSION['km']);
}

if ($ku['umoney'] != 0) {
$pendingIncome=pending_income_take((int)$ku['id']);
if ($pendingIncome !== null) {
$ku['umoney']='0';
money($pendingIncome);
}
}

if(isset($_SESSION['no_rubies'])){
no_rubies($_SESSION['no_rubies']);
unset($_SESSION['no_rubies']);
}

flash_render($_SESSION, 'no_money', 'no_money');

$money_new = razdelen($ku['money']);
$rubies_new = razdelen($ku['rubies']);
$euro_new = razdelen($ku['euro']);

if($ku['panel']==1)
{
echo "<div class='content block'><div style='text-align:right;padding:4px;' class='small'><span><span class='nobr'><img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".$money_new."</span> <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".$rubies_new."</span></div></p></div></div>";
}
if($ku['panel']==2)
{

echo "<div class='feedback'><p align='night'><img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".$money_new."</span> <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>".$rubies_new."</span></div></p></div>";
}


/*================================================//
//================================================*/

//журнал
[$new_jurnal, $new_mes_sql, $new_prez_sql] = array_values(db_row(
    "SELECT (SELECT COUNT(*) FROM jurnal WHERE id_user = ? AND `read` = '0') AS journal,
            (SELECT COUNT(*) FROM kolhoz_mail WHERE id_user = ? AND `read` = '0') AS mail,
            (SELECT COUNT(*) FROM kolhoz_gifts WHERE id_user = ? AND `read` = '0') AS gifts",
    array_fill(0, 3, (int)$ku['id'])
));
if($new_jurnal>=1){echo '<div class="feedback">Журнал <span class="title">(+'.$new_jurnal.')</span><br><a href="?jurnal">Просмотреть</a></div>';}
// Сообщение о новом письме
if($new_mes_sql>=1){echo '<div class="feedback">Новая почта <span class="title">('.$new_mes_sql.')</span><br><a href="?mail&new">Читать</a></div>';}

// Сообщение о новом подарке
if($new_prez_sql>=1){echo '<div class="feedback">Вам прислали подарок<span class="title">('.$new_prez_sql.')</span><br><a href="?presents='.$ku['id'].'">Смотреть</a></div>';
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_jalob` WHERE `read` = '0'"),0)!=0)
echo "".($ku['status']==3?"<div class='feedback'><div><img width='16' height='16' src='images/icons/mail_new.png' alt='o'>Новая Жалоба <span class='title'>(<span>".db_result(db_query("SELECT COUNT(*) FROM `kolhoz_jalob` WHERE `read` = '0'"),0)."</span>)</span><br><a href='?jalob'>Читать</a><br></div></div>":null)."";
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_tikets` WHERE `read` = '0'"),0)!=0)
echo "".($ku['status']==3?"<div class='feedback'><div><img width='16' height='16' src='images/icons/mail_new.png' alt='o'>Новый тикет <span class='title'>(<span>".db_result(db_query("SELECT COUNT(*) FROM `kolhoz_tikets` WHERE `read` = '0'"),0)."</span>)</span><br><a href='?tikets'>Читать</a><br></div></div>":null)."";}

if ($invite = db_row('SELECT id, id_collective, id_who FROM kolhoz_collective_invite WHERE id_user = ? LIMIT 1', [(int)$ku['id']])) {
$cti = db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective` WHERE `id` = '$invite[id_collective]'"));
$who = db_fetch_array(db_querll("SELECT `id` FROM `kolhoz_user` WHERE `id` = '$invite[id_who]'"));

if (isset($_GET['invite_collective']) && in_array($_GET['invite_collective'], ['yes', 'no'], true)) csrf_check();

if(isset($_GET['invite_collective']) && $_GET['invite_collective']=='yes' && !$cti){
    echo "<div class='feedback'>Колхоз больше не существует.</div>";
}
elseif(isset($_GET['invite_collective']) && $_GET['invite_collective']=='yes'){
$accepted = db_tx(static function () use ($ku, $invite, $time) {
    $userId = (int)$ku['id'];
    if (!db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$userId])) return false;
    $locked = db_row('SELECT `id`, `id_collective`, `id_who` FROM `kolhoz_collective_invite` WHERE `id` = ? AND `id_user` = ? FOR UPDATE', [(int)$invite['id'], $userId]);
    if (!$locked || !db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [(int)$locked['id_collective']])) return false;
    $membership = db_val('SELECT COUNT(*) FROM `kolhoz_collective_user` WHERE `id_user` = ?', [$userId]);
    if ($membership === null || (int)$membership > 0) return false;
    if (db_exec("INSERT INTO `kolhoz_collective_user` SET `id_user` = ?, `id_collective` = ?, `time` = ?, `status` = '7'", [$userId, (int)$locked['id_collective'], $time]) !== 1) return false;
    if (db_exec("INSERT INTO `kolhoz_collective_history` SET `id_user` = ?, `id_who` = ?, `id_collective` = ?, `time` = ?, `type` = 'in', `dei` = 'who'", [$userId, (int)$locked['id_who'], (int)$locked['id_collective'], $time]) !== 1) return false;
    if (db_exec('DELETE FROM `kolhoz_collective_invite` WHERE `id` = ? AND `id_user` = ?', [(int)$locked['id'], $userId]) !== 1) return false;
    return (int)$locked['id_collective'];
});
if ($accepted !== false) { header("Location:?collective=$accepted"); exit; }
else echo "<div class='feedback'>Не удалось принять приглашение.</div>";
}

elseif(isset($_GET['invite_collective']) && $_GET['invite_collective']=='no'){
db_querll("DELETE FROM `kolhoz_collective_invite` WHERE `id` = '$invite[id]'");
} else {
echo "<div class='feedback'><div><span>";
if ($who) {
    echo on_k($who['id'])." <a class='' href='?user=$who[id]'>".nc($who['id'])."</a>";
} else {
    echo 'Удалённый игрок';
}
echo "</span> приглашает Вас в свой колхоз ";
if ($cti) {
    echo "<a href='?collective=$cti[id]'><span>".hsc($cti['name'])."</span></a><br/>";
    echo "<img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?myfarm&invite_collective=yes".csrf_q()."'>Принять</a><br/>";
} else {
    echo "Колхоз больше не существует.<br/>";
}
echo "<img width='16' height='16' src='images/icons/delete.png' alt='o'> <a href='?myfarm&invite_collective=no".csrf_q()."'>Отказаться</a>";
echo "</div>\n
</div>";
}
}

$x = db_querll("SELECT * FROM `obyv`".($ku['status']==0?" WHERE `dostup` = '1'":null)." ORDER BY `id` DESC LIMIT 1");
while($row=db_fetch_assoc($x)){
if($ku['read_obyv']==0){
if(isset($_GET['read_obyv'])){
csrf_check();
db_querll("UPDATE `kolhoz_user` SET `read_obyv` = '1' WHERE `id` = '$ku[id]'");
header("Location:?center"); exit;
}
echo '<div class="feedback"><div>'.($row['name']!=NULL?'<font color="red"><b>'.$row['name'].'...</b></font><br/>':null).'';
echo ''.output_text($row['opis'], $row['id_user']).'<br/>';
if($row['ssylka']!=NULL)echo "<a href='http://$row[ssylka]'>Подробнее →</a><br>";
if($row['dostup']==1)$dostup='Всем';else $dostup='Администрации';
if($ku['status']>0)echo "Кому: $dostup<br>";
echo "Объявил: ";
$announcementAuthor=db_fetch_array(db_query("SELECT `id` FROM `kolhoz_user` WHERE `id` = ?", [(int)$row['id_user']]));
if ($announcementAuthor) {
    echo '<b>'.on_k($row['id_user']).' <a href="?user='.($row['id_user']).'">'.nc($row['id_user']).'</a></b><br/>';
} else {
    echo '<b>Удалённый игрок</b><br/>';
}
echo "<img width='16' height='16' src='images/icons/cross.png' alt='o'> <a href='?read_obyv".csrf_q()."'>Скрыть</a></div></div>";
}
}

if(isset($_SESSION['msg'])){
msg_game($_SESSION['msg']);
unset($_SESSION['msg']);
}

if(isset($_SESSION['msg_ns'])){
echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>".$_SESSION['msg_ns']."</span></li></ul></div>";
unset($_SESSION['msg_ns']);
}

if($ku['arena2']<$ku['arena2max'] && $ku['arena2time']<=$time){
db_querll("UPDATE kolhoz_user SET arena2time = '".($time+300)."' WHERE id = '$ku[id]'");
db_querll("UPDATE kolhoz_user SET arena2 = '".($ku['arena2']+10)."' WHERE id = '$ku[id]'");
}
?>