<?php 
echo "<div class='event'><h1>Выход</h1></div>";
echo "<div class='content'><ul class='block'><li><span class='title'>Вы уверены?</span></li><li><img alt='' width='16' height='16' src='images/icons/tick.png'> <a href='?outlogin=$ku[mdp]'><span>
Да, подтверждаю</span></a></li><li><img alt='' width='16' height='16' src='images/icons/cross.png'> <a href='?myfarm'><span>
Нет, отказываюсь</span></a></li></ul></div>";
include_once 'inc/foot.php';
?>