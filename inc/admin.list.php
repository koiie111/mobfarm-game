<?php 
require_admin();
if(isset($_GET['teh_on']))
{
csrf_check();
db_query("UPDATE `adminka` SET `teh` = '1' WHERE `id` = '1'");
}
if(isset($_GET['teh_off']))
{
csrf_check();
db_query("UPDATE `adminka` SET `teh` = '0' WHERE `id` = '1'");
}
echo '<div class="content"><div class="content block">';
echo "<ul>";
echo "<li><img width='16' height='16' src='images/icons/seat.png'> <a href='?admin=plants'>Растения</a></li>";
echo "<li><img width='16' height='16' src='images/icons/animal.png'> <a href='?admin=pets'>Животные</a></li>";
echo "<li><img width='16' height='16' src='images/icons/recipes.png'> <a href='?admin=recipes'>Рецепты</a></li>";
echo "<li><img width='16' height='16' src='images/icons/fish.png'> <a href='?admin=fish'>Рыбы</a></li>";
echo "<li><img width='16' height='16' src='images/icons/tree.png'> <a href='?admin=trees'>Деревья</a></li>";
echo "<br><li><img src='images/icons/user_male.png'> <a href='?admin=users'>Пользователи</a></li>";
echo "<br><li><img src='images/iconka/15_male.png'> <a href='?admin=iconupload'>Смена иконки</a></li>";

echo "<li><img width='16' height='16' src='images/icons/guild.png'> <a href='?admin=collectives'>Колхозы</a></li>";
echo "<br><li><img width='16' height='16' src='images/icons/trophy.png'> <a href='?admin=gos'>Госзаказ</a></li>";
echo "<li><img width='16' height='16' src='images/icons/soil.png'> <a href='?admin=soils'>Удобрения</a></li>";
echo "<li><img src='images/icons/experience.png'> <a href='?admin=levels'>Уровни</a></li>";
echo "<li><img src='images/icons/gift.png'> <a href='?admin=gifts'>Подарки</a></li>";
echo "<li><img src='images/icons/smiles.png'> <a href='?smiles'>Смайлы</a></li>";
echo "<br><li><img width='16' height='16' src='images/icons/mails.png'> <a href='?admin=obyv'>Объявления</a></li>";
echo "<li><img width='16' height='16' src='images/icons/mails.png'> <a href='?mailr'>Рассылка</a></li>";
echo "<li><img width='16' height='16' src='images/icons/new/ruby.png'> <a href='?admin=podarok'>Подарок игрокам/колхозам</a></li>";
echo "<li><a href='?admin_mod=0&log'>Журнал изменений ресурсов</a></li>";

if($adminka['teh']=='0')
{
echo "<br><a href='?admin&teh_on".csrf_q()."'><div class='s1s2'>Включить Тех. Работы</div></a></li>";
}else{
echo "<br><a href='?admin&teh_off".csrf_q()."'><div class='s1s2'>Выключить Тех. Работы</div></a>";
}
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
?>