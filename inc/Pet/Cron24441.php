<?php 
require_once __DIR__ . '/../../_cron/guard.php';
require_once __DIR__ . '/../bootstrap.php';
bootstrap_cli();


				db_query("UPDATE `Grey_Pet` SET `corm` =  '10';");

					db_query("UPDATE `Grey_Pet` SET `water` =  '10';");
$result = db_query("SELECT * FROM `kolhoz_user` WHERE `pet` = '1'");



$userings = db_fetch_assoc($result);
db_query("UPDATE `kolhoz_user` SET `rubies` = `rubies` +  '10000' WHERE `id` = '$userings[id]'");
$time=time();
db_query("INSERT INTO `kolhoz_mail` SET `id_user` = '$userings[id]', `id_kont` = '0', `msg` = 'Вам начислено 10к рубинов за питомца.', `time` = '$time', `type` = 'to'");

?>
