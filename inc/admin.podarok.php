<?php 
require_admin();

echo "<div class='event'><h1>Подарок игрокам/колхозам</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<ul>";
echo "<li><img alt= '' width='16' height='16' src='images/icons/money.png'>Подарить монеты <b><a href='?admin=podarok&mon_collec'>колхозам</a> | <a href='?admin=podarok&mon_user'>игрокам</a></b> </li>";
if(isset($_GET['mon_user']))
{
if($_GET['mon_user']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'user', 0, 'money', $_POST['money'] ?? null, true)) err_game('Не удалось выдать монеты');
else msg_game("Вы выдали всем игрокам по <img alt= '' width='16' height='16' src='images/icons/money.png'>".hsc((string)$_POST['money'])."");
}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&mon_user=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать монеты игрокам</span>
<div>Кол-во рубинов: <input name="money" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}
if(isset($_GET['mon_collec']))
{
if($_GET['mon_collec']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'collective', 0, 'money', $_POST['money'] ?? null, true)) err_game('Не удалось выдать монеты');
else msg_game("Вы выдали всем колхозам по <img alt= '' width='16' height='16' src='images/icons/money.png'>".hsc((string)$_POST['money'])."");
}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&mon_collec=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать монеты колхозам</span>
<div>Кол-во рубинов: <input name="money" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}
echo "<li><img alt= '' width='16' height='16' src='images/icons/ruby.png'>Подарить рубины <b><a href='?admin=podarok&rub_collec'>колхозам</a> | <a href='?admin=podarok&rub_user'>игрокам</a></b> </li>";
if(isset($_GET['rub_user']))
{
if($_GET['rub_user']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'user', 0, 'rubies', $_POST['rubies'] ?? null, true)) err_game('Не удалось выдать рубины');
else msg_game("Вы выдали всем игрокам по <img alt= '' width='16' height='16' src='images/icons/ruby.png'>".hsc((string)$_POST['rubies'])."");
}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&rub_user=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать рубины игрокам</span>
<div>Кол-во рубинов: <input name="rubies" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}
if(isset($_GET['rub_collec']))
{
if($_GET['rub_collec']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'collective', 0, 'rubies', $_POST['rubies'] ?? null, true)) err_game('Не удалось выдать рубины');
else msg_game("Вы выдали всем колхозам по <img alt= '' width='16' height='16' src='images/icons/ruby.png'>".hsc((string)$_POST['rubies'])."");
}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&rub_collec=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать рубины колхозам</span>
<div>Кол-во рубинов: <input name="rubies" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}
echo "<li><img alt= '' width='16' height='16' src='images/icons/zkl.png'>Подарить ключи <b><a href='?admin=podarok&zkl_user'>игрокам</a></b> </li>";
if(isset($_GET['zkl_user']))
{
if($_GET['zkl_user']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'user', 0, 'zkl', $_POST['zkl'] ?? null, true)) err_game('Не удалось выдать ключи');
else msg_game("Вы выдали всем игрокам по <img alt= '' width='16' height='16' src='images/icons/zkl.png'>".hsc((string)$_POST['zkl'])."");

}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&zkl_user=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать ключи</span>
<div>Кол-во ключей: <input name="zkl" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}




echo "<li><img alt= '' width='16' height='16' src='images/euro.png'>Подарить euro <b><a href='?admin=podarok&euro_user'>игрокам</a></b> </li>";
if(isset($_GET['euro_user']))
{
if($_GET['euro_user']=="ok")
{
csrf_check();
if (!admin_resource_change((int)$GLOBALS['ku']['id'], 'user', 0, 'euro', $_POST['euro'] ?? null, true)) err_game('Не удалось выдать евро');
else msg_game("Вы выдали всем игрокам по ".hsc((string)$_POST['euro'])." euro");


}
else
{
echo '<form action="http://'.$_SERVER['HTTP_HOST'].'/?admin=podarok&euro_user=ok" method="post" name="them">'.csrf_field().'
<div class="block event">
<span class="title">Выдать euro</span>
<div>Кол-во euro: <input name="euro" value="">
<div><input type="submit" value="Выдать"></form></div></div></div>';
}
}
echo "</ul>";
echo "<li class='pt'><img src='images/icons/back.png'> <a href='?admin'>Вернутся</a>";
echo "</div>";
include_once 'inc/foot.php';
?>
