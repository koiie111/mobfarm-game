<?php
if(isset($_GET['golos']) && is_admin($ku))
{
echo"<div class='event'><h1>Голосование</h1></div>";
echo"<div class='content block'>";
$golos=db_fetch_assoc(db_query("SELECT * FROM `kolhoz_forum` WHERE `mother` = '$forum[id]' ORDER BY `time` ASC LIMIT 1"));

if(isset($_POST['ok']))
{

$name=htmlspecialchars(my_esc($_POST['vopr']));
$var1=htmlspecialchars(my_esc($_POST['var1']));
$var2=htmlspecialchars(my_esc($_POST['var2']));
$var3=htmlspecialchars(my_esc($_POST['var3']));
$var4=htmlspecialchars(my_esc($_POST['var4']));
$var5=htmlspecialchars(my_esc($_POST['var5']));
db_query("INSERT INTO `golos` SET `name` = '$name', `var1` = '$var1', `var2` = '$var2', `id_var` = '$forum[id]' ");

$id_gol=db_insert_id();
db_query("UPDATE `kolhoz_forum` SET `golos` = '$id_gol' WHERE `id` = '$golos[id]' LIMIT 1");
if(isset($var3))
{

db_query("UPDATE `golos` SET `var3` = '$var3' WHERE `id` = '$id_gol' LIMIT 1");
}
if(isset($var4))
{
db_query("UPDATE `golos` SET `var4` = '$var4' WHERE `id` = '$id_gol' LIMIT 1");
}
if(isset($var5))
{
db_query("UPDATE `golos` SET `var5` = '$var5' WHERE `id` = '$id_gol' LIMIT 1");
}
$_SESSION['msg']="Добавлено";
header("Location: ?forum=$forum[id]");
}

echo"<form method='post'>".csrf_field()."";
echo"<label>Вопрос:<br><textarea class='wide' rows='4' name='vopr'></textarea></label><br>";
echo"Вариант #1:<br><input type='text' value='' name='var1'><br>";
echo"Вариант #2:<br><input type='text' value='' name='var2'><br>";
echo"Вариант #3(не обязательно):<br><input type='text' value='' name='var3'><br>";
echo"Вариант #4(не обязательно):<br><input type='text' value='' name='var4'><br>";
echo"Вариант #5(не обязательно):<br><input type='text' value='' name='var5'><br>";
echo"<input type='submit' name='ok' value='Добавить'></form></div>";
include_once"inc/foot.php";
}
?>