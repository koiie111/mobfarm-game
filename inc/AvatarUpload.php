<?php 
if(isset($_FILES['file']))
{
$type = $_FILES['file']['type'];
if ($type!='image/jpeg' && $type!='image/jpg' && $type!='image/png' && $type!='image/gif')
{
	err_game('Это не картинка '.$type);
}
else //если картинка
{
$tmp = $_FILES['file']['tmp_name'];
if (safe_move_uploaded_file($tmp, "images/avatars/$ku[id].png")) {
    $_SESSION['msg']="Фотография загружена!";
    header("location: ?AvatarUpload");
    exit;
}
err_game('Не удалось сохранить картинку');
}
}
echo '<div class="event"><h1>Настройка аватара</h1></div>';
echo "</div><div class='content block'>Ваш текущий аватар:</br>";
if (isset($ku['id']) && file_exists('images/avatars/'.$ku['id'].'.png')){$avatarVersion=hash_file('sha256', 'images/avatars/'.$ku['id'].'.png'); echo "<img style='border:1px solid #FFFFFF; border-radius:20px;margin-top:1px;' width='40%' height='40%' src='images/avatars/$ku[id].png?v=$avatarVersion'>";} else {echo "<img width='35%' src='images/noava.gif'>";}
if(!isset($ku['ava'])){echo'</br>Заменить аватар: ';}else{echo'</br>Загрузить аватар: ';}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "<input type='file' name='file' /><br/>\n";
echo "<input value='Загрузить' type='submit' name='ok' /><br /></form></div>\n";

include_once 'inc/foot.php';?>
