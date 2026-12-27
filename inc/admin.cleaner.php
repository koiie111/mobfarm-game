<?php 
require_admin();
// Диспетчер передаёт проверенный маршрут и подпись административной страницы.
if (!isset($admin, $admin_name) || !is_string($admin) || !is_string($admin_name)) { http_response_code(404); return; }
if (($_GET['del'] ?? '') === 'all' || isset($_GET['mypool_inf'])) csrf_check();
$num=0;


if(isset($_GET['myfarm_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Грядки</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_ground`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_ground` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_ground`");

$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&myfarm_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_ground`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&myfarm_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

//end myfarm

if(isset($_GET['mypetfarm_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Загоны</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_petground`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_petground` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_petground`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mypetfarm_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_petground`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mypetfarm_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

//end mypetfarm

if(isset($_GET['myozero_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Озеро</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_pond`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_pond` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_pond`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&myozero_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_pond`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&myozero_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

//end ozero


if(isset($_GET['mypool_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Пруды</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_pool`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_pool` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_pool`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mypool_inf".csrf_q());exit;}

$q = db_query("SELECT * FROM `kolhoz_pool`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}
db_query("OPTIMIZE TABLE `kolhoz_pool`");
if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mypool_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

//end pool


if(isset($_GET['mysellar_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Погреб</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_sellar`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_sellar` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_sellar`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mysallar_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_sellar`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mysellar_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['mysellar_seat_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Погреб Состав рецепта</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_sellar_tmp`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_sellar_tmp` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_sellar_tmp`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mysallar_seat_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_sellar_tmp`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mysellar_seat_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['mysellar_history_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Погреб Последние заготовки</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_history_recept`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_history_recept` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_history_recept`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mysallar_history_recept_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_history_recept`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mysellar_history_recept_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['mysellar_my_recept_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Погреб Книга рецептов</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_my_recept`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_my_recept` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_my_recept`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mysallar_my_recept_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_my_recept`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&mysellar_my_recept_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}
//end sellar

if(isset($_GET['warehouse_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Амбар</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_warehouse`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_warehouse` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_warehouse`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&warehouse_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_warehouse`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&warehouse_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}


if(isset($_GET['box_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Сундуки</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_box`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_box` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_box`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&box_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_box`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&box_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['key_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Ключи</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_key`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_key` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_key`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&key_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_key`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;
}}

if($num>0)echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
else
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";



echo"<a href='/?admin=$admin&key_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['forum_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Форум</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_forum` WHERE `type` = 'komm'");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_forum` WHERE `id_user` = '$f[id_user]' AND `type` = 'komm'");
}}
db_query("OPTIMIZE TABLE `kolhoz_forum`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&forum_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_forum` WHERE `type` = 'komm'");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&forum_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}
//end forum






if(isset($_GET['chat_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Чат</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'komm'");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_chat` WHERE `id_user` = '$f[id_user]' AND `type` = 'komm'");
}}
db_query("OPTIMIZE TABLE `kolhoz_chat`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&chat_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_chat` WHERE `type` = 'komm'");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&chat_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}
//end chat
if(isset($_GET['mail_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Почта</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_mail`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_mail` WHERE `id_user` = '$f[id_user]' OR `id_kont` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_mail`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&mail_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_mail`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}


echo"<a href='/?admin=$admin&mail_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

//end chat
if(isset($_GET['friends_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Друзья</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_friends`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_friends` WHERE `id_user` = '$f[id_user]' OR `id_kont` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_friends`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&friends_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_friends`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&friends_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['blacklist_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Чёрный список</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_blacklist`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_blacklist` WHERE `id_user` = '$f[id_user]' OR `id_kont` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_blacklist`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&blacklist_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_blacklist`");

echo"<div>Удаление комментарий в чате от призраков</br>";
while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}

echo '</div>';

echo"<a href='/?admin=$admin&blacklist_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['collections_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Коллекции</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_collections`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_collections` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_collections`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&collections_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_collections`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&collections_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['selsovet_user_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Сельсовет юзер</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_collective_user`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_collective_user` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_collective_user`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&selsovet_user_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_collective_user`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&selsovet_user_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}


if(isset($_GET['selsovet_chat_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Сельсовет чат</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_collective_chat`");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("DELETE FROM `kolhoz_collective_chat` WHERE `id_user` = '$f[id_user]'");
}}
db_query("OPTIMIZE TABLE `kolhoz_collective_chat`");
$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&selsovet_chat_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_collective_chat`");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[id_user]' LIMIT 1"));
if($f['id_user']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&selsovet_chat_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

if(isset($_GET['zags_user_inf'])){
echo "<div class='event'><h1><a href='?admin=$admin'>$admin_name</a> / Загс юзер</h1></div>";
echo '<div class="content"><div class="block">';
if(isset($_GET['del']) && $_GET['del'] == 'all'){
$sql = db_query("SELECT * FROM `kolhoz_user` WHERE `brak` > '0'");

while($f = db_fetch_array($sql)){

$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[brak]' LIMIT 1"));


if(empty($a['id'])){
$num++;
db_query("UPDATE `kolhoz_user` SET `brak` = '0' WHERE `brak` = '$f[brak]'");

}}

$_SESSION['msg'] = "Удалено $num записей";
header("Location: ?admin=$admin&zags_user_inf");exit;}

$q = db_query("SELECT * FROM `kolhoz_user` WHERE `brak` > '0'");


while ($f = db_fetch_array($q)){
$a = db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$f[brak]' LIMIT 1"));
if($f['brak']!=($a['id'] ?? null)){
$num++;

}}

if($num>0){
echo"<img src='images/icons/delete.png'> <font color='red'>В таблице <b>$num</b> записей для удаления.</font></br>";
}else{
echo"<img src='images/icons/tick.png'> <font color='green'>В таблице все отлично</font></br>";}



echo"<a href='/?admin=$admin&zags_user_inf&del=all".csrf_q()."'>Очистка таблицы</a></br>";
echo "</div>";
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?admin=list'>Админка</a> / $admin_name</h1></div>";
echo '<div class="content"><div class="block">';
echo"<li><img width='16' height='16' src='images/icons/plants.png' alt='*'> <a href='/?admin=$admin&myfarm_inf'>Грядки</a></li>";
echo"<li><img width='16' height='16' src='images/icons/fish.png' alt='*'> <a href='/?admin=$admin&myozero_inf'>Озеро</a></li>";
echo"<li><img width='16' height='16' src='images/icons/pool.png' alt='*'> <a href='/?admin=$admin&mypool_inf".csrf_q()."'>Пруды</a></li>";
echo"<li><img width='16' height='16' src='images/icons/zagon.png' alt='*'> <a href='/?admin=$admin&mypetfarm_inf'>Загоны</a></li>";
echo"<li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='/?admin=$admin&mysellar_inf'>Погреб</a></li>";
echo"<li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='/?admin=$admin&mysellar_seat_inf'>Погреб  Состав рецепта</a></li>";
echo"<li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='/?admin=$admin&mysellar_history_inf'>Погреб  Последние заготовки</a></li>";
echo"<li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a href='/?admin=$admin&mysellar_my_recept_inf'>Погреб  Книга рецептов</a></li>";
echo"<li><img width='16' height='16' src='images/icons/warehouse.png' alt='o'> <a href='/?admin=$admin&warehouse_inf'>Амбар</a></li>";
echo"<li><img width='16' height='16' src='images/icons/warehouse.png' alt='o'> <a href='/?admin=$admin&box_inf'>Сундуки</a></li>";
echo"<li><img width='16' height='16' src='images/icons/warehouse.png' alt='o'> <a href='/?admin=$admin&key_inf'>Ключи</a></li>";
echo"<li><img width='16' height='16' src='images/icons/forum.png' alt='*'> <a href='/?admin=$admin&forum_inf'>Форум</a></li>";
echo"<li><img width='16' height='16' src='images/icons/chat.png' alt='*'> <a href='/?admin=$admin&chat_inf'>Чат</a></li>";
echo"<li><img width='16' height='16' src='images/icons/mails.png' alt='*'> <a href='/?admin=$admin&mail_inf'>Почта</a></li>";
echo"<li><img width='16' height='16' src='images/icons/favorite.png' alt='*'> <a href='/?admin=$admin&friends_inf'>Друзья</a></li>";
echo"<li><img width='16' height='16' src='images/icons/quest.png' alt='*'> <a href='/?admin=$admin&blacklist_inf'>Чёрный список</a></li>";
echo"<li><img width='16' height='16' src='images/icons/ruby.png' alt='*'> <a href='/?admin=$admin&collections_inf'>Коллекции</a></li>";
echo"<li><img width='16' height='16' src='images/icons/rating.png' alt='o'> <a href='/?admin=$admin&selsovet_user_inf'>Сельсовет юзер</a></li>";
echo"<li><img width='16' height='16' src='images/icons/selsovet.png' alt='o'> <a href='/?admin=$admin&selsovet_chat_inf'>Сельсовет чат</a></li>";
echo"<li><img width='16' height='16' src='images/icons/selsovet.png' alt='o'> <a href='/?admin=$admin&zags_user_inf'>Загс юзер</a></li>";




echo "</div>";
include_once 'inc/foot.php';
?>