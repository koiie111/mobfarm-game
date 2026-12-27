<?php 
if(isset($_POST['nick']) && isset($_GET['ok']))
{
$ank=db_row('SELECT `id` FROM `kolhoz_user` WHERE `nick` = ?', [(string)$_POST['nick']]);
if($ank !== null)
{
header("Location:?user=$ank[id]"); exit;
}
else echo err_game("Игрок не найден");
}
echo "<div class='event'><h1>Поиск игроков</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
echo "Введите ник игрока:</span><br/><form method='post' action='?search&ok'>".csrf_field()."";
echo "<input type='text' name='nick' value=''><br/>";
echo "<input type='submit' name='ok' value='Поиск'>";
echo "</form></div>";
include_once 'inc/foot.php';
?>