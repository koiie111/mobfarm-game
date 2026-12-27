<?php 
require_admin();
if (isset($_GET['save'])) csrf_check();
echo "<div class='content block'>";
if(isset($_GET['yes']))echo 'Объявление отправлено!<br/>';
echo '<form action="?admin=obyv&save" method="post">'.csrf_field().'';
echo 'Имя: (не обязательно)<br/>';
echo '<input name="name" type="text" value=""/><br/>';
echo 'Описание:<br/>';
echo '<textarea name="opis"></textarea><br/>';
echo 'Ссылка: (без http://)
<textarea name="ssylka"></textarea><br/>';
echo '<li>
<label>
<div>Кому:</div>
<div><select name="dostup"><option selected="selected" value="1">Всем</option><option
value="2">Администрации</option></select></div>
</label>
</li>';
echo '<input type="submit" value="Отправить"/>';
echo '</form>';

if(isset($_GET['save']) && isset($_POST['dostup']) && in_array((string)$_POST['dostup'], ['1','2'], true)){
$dostup=(int)$_POST['dostup'];
$name=htmlspecialchars(db_escape(trim($_POST['name'] ?? '')));
$opis=htmlspecialchars(db_escape(trim($_POST['opis'] ?? '')));
$ssylka=htmlspecialchars(db_escape(trim($_POST['ssylka'] ?? '')));
if(!$opis)echo 'Должно быть заполнено хотя бы Описание!';
db_querll("INSERT INTO `obyv` (`name`,`opis`,`id_user`,`ssylka`,`dostup`)VALUES('$name','$opis','".$ku['id']."','$ssylka','$dostup')");
db_querll("UPDATE `kolhoz_user` SET `read_obyv` = '0'".($_POST['dostup']==2?" WHERE `status` > '0'":null)."");
header("Location:?admin=obyv&yes"); exit;
}

include_once 'inc/foot.php';
?>