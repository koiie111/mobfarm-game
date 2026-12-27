<?php 
if(isset($_POST['ok']) && $_POST['mdp']==$ku['mdp'] && intval($_POST['sum'])>0)
{
$summ=intval($_POST['sum']);
$sum=(($summ/100)*10)+$summ;
  $cena=1000;
  $zags =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet_Zags` WHERE `id_user` = '$ku[id]'"));

$komu=intval($_POST['sum']);
  $ankBrak =db_fetch_array(db_querll("SELECT * FROM `Grey_Pet` WHERE `id_user` = '$komu'"));

  if($ku['rubies']>=$cena && $zags<1 && $komu!=$ku['id'] && $ank['pol']!=$ku['pol'])
{
db_query("UPDATE `kolhoz_user` SET `rubies` = '".($ku['rubies']-$cena)."' WHERE `id` = '$ku[id]'");
$komu=intval($_POST['sum']);
db_query("INSERT INTO `Grey_Pet_Zags` SET `kto` = '$ku[id]', `komu` = '$komu', `time` = '$time'");
  if($num<4)db_query("INSERT INTO `kolhoz_mail` SET `id_user` = '$komu', `id_kont` = '$ku[id]', `msg` = 'Я сделал предложение вашему питомцу. Пройдите в мой питомец для принятия решения.', `time` = '$time', `type` = 'to'");

msg_game("Предложение успешно сделано");
}
  else msg_game("Произошла ошибка");
}
echo "<div class='event'><h1>Сделать предложение</h1></div>";
echo "<div class='content'>";
echo "<div class='block'>";
echo "Введите ID игрока:</span><br/><form method='post'>".csrf_field()."";
echo "<input type='text' name='sum' value=''><input type='hidden' name='mdp' value='$ku[mdp]'><br/>";
echo "<input type='submit' name='ok' 
value=Сделать><br>";
echo"Стоимость предложения 1'000'рубинов";
echo "</form></div>";

include_once 'inc/foot.php';
?>