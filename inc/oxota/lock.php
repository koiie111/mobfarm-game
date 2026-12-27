<?php

echo"<div class='block'>";
$user=$ku;

if(!isset($ku)){
header("Location:/");
exit;
}


$action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
switch ($action){
default:
echo "<center>";
echo "<a href='?ohota_lock&action=lok0".csrf_q()."'><img src='img/lok1.png' width='100px' alt='' /></a>\n";
echo "<a href='?ohota_lock&action=lok1".csrf_q()."'><img src='img/lok2.png' width='100px' alt='' /></a>\n";
echo "<a href='?ohota_lock&action=lok2".csrf_q()."'><img src='img/lok3.png' width='100px' alt='' /></a>\n";
echo "</center>";
break;

case 'lok0':
csrf_check();
db_query("UPDATE `oxota` SET `lok` = '1' WHERE `ids` = '$user[id]'");
echo "<div class='event'>Локация успешно сменилась!</div>";
break;
#######
case 'lok1':
csrf_check();
db_query("UPDATE `oxota` SET `lok` = '2' WHERE `ids` = '$user[id]'");
echo "<div class='event'>Локация успешно сменилась!</div>";
break;
#######
case 'lok2':
csrf_check();
db_query("UPDATE `oxota` SET `lok` = '3' WHERE `ids` = '$user[id]'");
echo "<div class='event'>Локация успешно сменилась!</div>";
break;
}
echo "<div class='event'><a href='?ohota_index&id=$user[id]'>Назад</a></div></div>";

include_once 'inc/foot.php';
?>