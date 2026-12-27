<?php 
if(isset($_POST['name']) && isset($_GET['ok']))
{
$ct=db_row('SELECT `id` FROM `kolhoz_collective` WHERE `name` = ?', [(string)$_POST['name']]);
if($ct !== null)
{
header("Location:?collective=$ct[id]"); exit;
}
else echo err_game("Колхоз не найден");
}
echo "<div class='event'><h1>Поиск колхозов</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
echo "Введите название колхоза:</span><br/><form method='post' action='?search_collective&ok'>".csrf_field()."";
echo "<input type='text' name='name' value=''><br/>";
echo "<input type='submit' name='ok' value='Поиск'>";
echo "</form></div>";
include_once 'inc/foot.php';
include_once 'inc/foot.php';
?>