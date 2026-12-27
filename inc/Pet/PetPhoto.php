<?php 
$cena=5000;
if(isset($_FILES['file']))
{
if($ku['rubies']>=$cena){
$type = $_FILES['file']['type'];
if ($type!=='image/jpeg' && $type!=='image/jpg' && $type!=='image/gif' && $type!=='image/png'){$err=1;err_game('Это не картинка');}

if (!isset($err))
{
$tmp = $_FILES['file']['tmp_name'];
safe_move_uploaded_file($tmp, "images/PetPhoto/$ku[id].png");
$ku['rubies']=minus_rubies($cena);

header("location: ?user=$ku[id]");
}
}
else no_rubies($cena-$ku['rubies']);}
echo '<div class="event"><h1></h1></div>';
echo '<div class="content"><div class="block"><div class="small">Цена смены фото питомца: <span class="title"><b>'.$cena.'</b></span> <img width="16" height="16" src="images/icons/ruby.png" alt="o"></span></div>';
{
if(!isset($ku['ava'])){echo'</br>Заменить фото:';}else{echo'</br>Загрузить фото:';}
echo "<form method=\"post\" enctype='multipart/form-data'>".csrf_field()."\n";
echo "<input type='file' name='file' /><br/>\n";
echo "<input value='Загрузить' type='submit' name='ok' /><br /></form>\n";
}


include_once 'inc/foot.php';?>