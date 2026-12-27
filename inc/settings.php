<?php 
if(isset($_POST['oldpassword']) && isset($_POST['password']) && isset($_POST['password2']) && isset($_POST['pol'], $_POST['mdp']) && $_POST['mdp']==$ku['mdp'])
{
if($_POST['password']!=NULL && $_POST['password2']!=NULL)
{
if (!auth_verify($ku, $_POST['oldpassword'])){$err=1;err_game('Старый пароль введён неверно.');}
elseif (strlen2($_POST['password'])<6){$err=1;err_game('По соображениям безопасности пароль не может быть короче 6 символов');}
elseif(strlen2($_POST['password'])>32){$err=1;err_game('Длина пароля превышает 32 символа');}
elseif ($_POST['password']!=$_POST['password2']){$err=1;err_game('Пароли не совпадают');}
else
{
if (db_querll('UPDATE `kolhoz_user` SET `password` = ? WHERE `id` = ?', [auth_hash($_POST['password']), $ku['id'] ?? 0])) {
    session_regenerate_id(true);
} else {
    $err=1;err_game('Не удалось изменить пароль.');
}
}
}
if($_POST['pol']==0)$pol=0;else $pol=1;
if($pol!=$ku['pol'])$ku['pol']=update_ku('pol',$pol);
if(isset($_POST['mail']) && array_key_exists('mail', $ku))
{
$mail=$_POST['mail']==0?0:1;
if($mail!=$ku['mail'])$ku['mail']=update_ku('mail',$mail);
}
if(isset($_POST['panel']))
{
$panel=$_POST['panel']==0?0:1;
if($panel!=$ku['panel'])$ku['panel']=update_ku('panel',$panel);
}
if(isset($_POST['panelverh']))
{
$panelverh=$_POST['panelverh']==0?0:1;
if($panelverh!=$ku['panelverh'])$ku['panelverh']=update_ku('panelverh',$panelverh);
}
if(isset($_POST['polosa']))
{
$polosa=$_POST['polosa']==0?0:1;
if($polosa!=$ku['polosa'])$ku['polosa']=update_ku('polosa',$polosa);
}
if(isset($_POST['invitect']) && array_key_exists('invitect', $ku))
{
$invitect=$_POST['invitect']==0?0:1;
if($invitect!=$ku['invitect'])$ku['invitect']=update_ku('invitect',$invitect);
}


if(!isset($err))msg_game("Настройки успешно сохранены.");
}
if(isset($_FILES['inc']))
{
$type = $_FILES['inc']['type'];


if (!isset($err))
{
header("location: ?user=$ku[id]"); exit;
}
}
?>
<div class="event"><h1>Настройки</h1></div>



<?php 



if(isset($_FILES['inc']))
{
$type = $_FILES['inc']['type'];
if ($type!='image/jpeg' && $type!='image/jpg')
{
	err_game('Это не картинка '.$type);
}
else //если картинка
{
$tmp = $_FILES['inc']['tmp_name'];
safe_move_uploaded_file($tmp, "images/avatars/$ku[id].png");

$_SESSION['msg']="Фотография загружена!";
header("location: ?settings");
exit;
}
}
echo "</div></div>";
?>



<div class="content block">


<form method="post"><?php echo csrf_field(); ?><div style="width:0px;height:0px;position:absolute;left:-100px;top:-100px;overflow:hidden"><input type="hidden" name="mdp" value="<?php  echo $ku['mdp'];?>"></div>
<ul>
<li class="pt">
<label>Текущий пароль:<br>
<input type="text" value="" name="oldpassword">
<div class="small minor">
Для смены пароля потребуется ввести текущий пароль.
</div>
</label>
</li>
<li class="pt">
<label>Пароль:<br>
<input type="password" value="" name="password">
</label>
<div class="small minor">
Пароль должен быть длиной от 6 до 32 символов.
</div>
</li>
<li class="pt">
<label>Повтор пароля:<br>
<input type="password" value="" name="password2">
</label>
</li>
<li class="pt">
<label>Пол:<br>
<select name="pol"><option<?php  if($ku['pol']==1)echo " selected='selected'";?> value="1">Мужской</option><option value="0"<?php  if($ku['pol']==0)echo " selected='selected'";?>>Женский</option></select>
</li>
<li class="pt">
<label>Почта:<br><select name="mail"><option<?php  if(($ku['mail'] ?? 0)==0)echo " selected='selected'";?> value="0">Открыта</option><option value="1"<?php  if(($ku['mail'] ?? 0)==1)echo " selected='selected'";?>>Закрыта</option></select>

</label>
</li>
<li class="pt">
<label>Приглашения в колхоз:<br>
<select name="invitect"><option<?php  if(($ku['invitect'] ?? 0)==0)echo " selected='selected'";?> value="0">Принимать</option><option value="1"<?php  if(($ku['invitect'] ?? 0)==1)echo " selected='selected'";?>>Игнорировать</option></select>
</label>
</li>
<li class="pt">
<label>Панель вверху:<br>
<select name="panel"><option<?php  if($ku['panel']==1)echo " selected='selected'";?> value="1">Показывать</option><option value="0"<?php  if($ku['panel']==0)echo " selected='selected'";?>>Скрывать</option></select>
</label>
</li>
<li class="pt">
<label>Полоса опыта:<br>
<select name="polosa"><option
<?php 
if($ku['polosa']==1)
echo " selected='selected'";?> value="1">Показывать</option><option value="0"<?php  
if($ku['polosa']==0)
echo " selected='selected'";?>>Скрывать</option></select>
</label>
</li>
<li class="pt">

<label>Email:<br>
<input type="text" value="
<?php 
$q=explode('@', (string)($ku['email'] ?? ''), 2);
echo '******@'.($q[1] ?? '');
?>"name="email" disabled="disabled">

</li>
<li class="pt">
</label>
</li>


<div class="small minor">
Email необходим для восстановления пароля.<br></div>
</li>
<li class="pt">
<input type="submit" value="Сохранить"><br>
<center><a href='?change_nickname'>Сменить Ник</a>
| <a href='?auto'>Автологин</a>
</li>
</ul>
</form>



<?php 
if(isset($_GET['verh']))
{
csrf_check();
db_query("UPDATE `kolhoz_user` SET `verh` = '".($ku['verh']==1?"0":"1")."' WHERE `id` = '$ku[id]'");
header("Location:?settings");
exit;
}
if(isset($_GET['polosa']))
{
csrf_check();
db_query("UPDATE `kolhoz_user` SET `polosa` = '".($ku['polosa']==1?"0":"1")."' WHERE `id` = '$ku[id]'");
header("Location:?settings");
exit;
}

return ROUTE_RENDERED;?>
