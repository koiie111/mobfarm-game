<?php
// Подключение к серверу и выбор базы
include_once dirname(__FILE__).'/db.php';
if(!db_connect($sot_db_host, $sot_db_user_name, $sot_db_password, $sot_db_name))
{
echo "Нет соединения с сервером базы<br />*проверьте параметры подключения и существование базы";
exit;
}
?>