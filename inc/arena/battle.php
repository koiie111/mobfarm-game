<?php

$user=$ku;
$udata2 = $ku;


$arena_o = db_fetch_array(db_query("SELECT * FROM `arena` WHERE `oponent` = '$ku[nick]'"));
$arena_w = db_fetch_array(db_query("SELECT * FROM `arena` WHERE `lider` = '$ku[nick]'"));
if($arena_o && $arena_o['oponent'] == $user['nick']) { header('Location: ?go_boy'); exit; } //// если есть уже в бою
if($arena_w && $arena_w['lider'] == $user['nick']) { header('Location: ?go_boy'); exit; }  //// если есть уже в бою



csrf_check();
@$id=intval($_GET['id']);



if(empty($id))
{
echo '<div class="block">Ошибка...</div>';

include_once 'inc/foot.php';

}
$req = db_query("SELECT * FROM `arena` WHERE `id`='$id' and `status` = 'on'");
$avto = db_num_rows($req);
$arena = db_fetch_array($req);


if($arena && $arena['lider'] == $user['nick']) {
header('Location: ?go_boy&LinkNoUser');  //// перенаправляем хулиганов
exit;
}

if($avto <= 0)
{
echo '<div class="block">Ошибка...</div>';
include 'inc/foot.php';
exit;
}
if($ku['arena2'] < $arena['min_lvl'])
{
echo'<div class="block">Ваш уровень слишком мал.</div>';
include_once 'inc/foot.php';
}
if($ku['arena2'] > $arena['max_lvl'] && $ku['arena2'] == $arena['max_lvl'])
{
echo'<div class="block">Ваш уровень слишком велик.</div>';
include_once 'inc/foot.php';
}
$req = db_query("SELECT * FROM `tmp_arena` WHERE `oponent`='".$udata2['nick']."'");
$avto = db_num_rows($req);
if($avto > 0)
{
echo '<div class="block">Ошибка...</div>';
include 'inc/foot.php';
exit;
}
$times = time() + 600;
db_query("INSERT INTO `arena_h` SET `user` = '".$udata2['nick']."', `who` = '".$arena['lider']."', `time` = '$time'");
db_query("UPDATE `arena` SET `oponent` = '".$udata2['nick']."', `status` = 'off', `timer` = '$times' WHERE `id` = '$id' LIMIT 1");
db_query("UPDATE `tmp_arena` SET `oponent` = '".$udata2['nick']."' WHERE `usr` = '".$arena['lider']."' LIMIT 1");
db_query("INSERT INTO `tmp_arena` SET `usr` = '".$udata2['nick']."', `id_user` = '".$udata2['id']."', `oponent` = '".$arena['lider']."', `step` = 'not'");
header('Location: ?go_boy'); exit;
?>