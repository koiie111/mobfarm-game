<?php
require_once 'inc/lib/action_token.php';

echo"<div class='block'>";
echo'<div class="minor">';
$user=$ku;
if(!isset($ku)){
  header("Location:/");
  exit;
}


if(db_result(db_query("SELECT COUNT(*) FROM `oxota` WHERE `ids`='".$user['id']."'"),0)=='0'){
  db_query("INSERT INTO `oxota`(`ids`, `time_s`, `date_r`) VALUES('".$user['id']."', '".time()."', '".time()."')");
  header("Location: ?ohota_index&".passgen());
  exit;
}


$arr=db_fetch_array(db_query("SELECT * FROM `oxota` WHERE `ids`='$user[id]'"));


echo "<div class='event'>\n";
echo "<a href='?ohota_lock'><img src='img/lokicon.png' alt='Локация'/></a>\n<a href='?ohota_top'><img src='img/top.png' alt='Топ'/></a>\n";
echo "</div>\n";





echo "<center><img src='img/lok$arr[lok].png' alt='kaktuz'/></center>";






echo "Патроны: $arr[patron]<br />\n";
echo "Убито зверей: $arr[zvereu_ubito]<br />\n";


echo "<div class='event'>\n";
echo "<a href='?ohota_pokypka'><img src='img/shop.png' alt='Магазин'/></a>\n<a href='?ohota_xran'><img src='img/al.png' alt='Склад'/></a>\n<a href='?ohota_ok".csrf_q()."&once=".action_token_issue((int)$user['id'], 'hunt_shot')."'><img src='img/oxota.png' alt='Охота'/></a></div>\n";
echo "</div><br/><img width='16' height='16' src='images/icons/advice.png' alt='o'> <span class='title'>Добычу можно обменять на опыт. Чем выше ваш уровень, тем больше опыта вы получите.</span></div>\n";


include_once 'inc/foot.php';
?>