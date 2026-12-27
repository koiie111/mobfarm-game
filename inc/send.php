<?php 
if (isset($_POST['save']) && isset($_POST['msg']))
{

$msg=$_POST['msg'];
if (isset($_POST['translit']) && $_POST['translit']==1)$msg=translit($msg);
$messageLimit=(int)app_config_get('BROADCAST_MESSAGE_MAX_CHARS');
if (strlen2($msg)>$messageLimit)$err='Сообщение превышает '.$messageLimit.' символа';
if (strlen2($msg)<2)$err='Слишком короткое сообщение';
if (!isset($err))
{
$q=db_querll("SELECT `id` FROM `kolhoz_user` WHERE `id` != $user[id]");
$msg=db_escape($msg);
while ($us = db_fetch_array($q))
{
db_querll("INSERT INTO `kolhoz_mail` (`id_user`, `id_kont`, `msg`, `time`, `type`) values('$user[id]', '$us[id]', '$msg', '$time', 'to')");
}

msg('Сообщения успешно отправлены');



}



}



$count=db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_user`"),0);
echo'Всего пользователей: <b>'.$count.'</b><br/>';
echo "<form method=\"post\" action=\"?\">".csrf_field()."\n";
echo "Сообщение:<br />\n<textarea name=\"msg\"></textarea><br />\n";
if ($user['set_translit']==1)echo "<input type=\"checkbox\" name=\"translit\" value=\"1\" /> Транслит<br />\n";

echo "<input value=\"Отправить\" name='save' type=\"submit\" />\n";
echo "</form>\n";


?>
