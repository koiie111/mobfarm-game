<?php 
echo "<div class='event'><h1>Город</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
echo "<center><img width='100%' src='images/8m.png'></center>";





echo "<li><img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?shop'>Магазин</a></li><li><img width='16' height='16' src='images/icons/converter.png' alt='o'> <a href='?converter'>Обменник</a></li><li><img width='16' height='16' src='images/icons/tomato.png' alt='o'> <a href='?buy_plant'>Овощебаза</a></li>";
if($ku['level']>15){ echo "<li><img width='16' height='16' src='images/icons/rating.png' alt='o' /> <a href='?ohota_index'>Охота</a></li>";}


echo '<div class="list"><img width="16" height="16" src="images/icons/center.png" alt="o"> <a href="?elysium">Элизиум</a></div>';

if($ku['level']>=35)echo "<div class='list'><img width='16' height='16' src='images/icons/lottery.png' > <a href='?lottery'>Лотерея</a></div>";
echo "<div class='list'><img width='16' height='16' src='images/icons/zags.png'> <a href='?zags'>Загс</a></div><br>";

echo "<div class='list'><img width='16' height='16' src='images/icons/online.png' alt='o'> <a href='?online'>Онлайн</a> <span class='title'>(<span>".db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_user` WHERE `date_last` > '".(time()- 600)."'"), 0)."</span>)</span></div>";
echo "<div class='list'><img width='16' height='16' src='images/icons/guilds.png' alt='o'>  <a href='?collectives'>Колхозы</a></div>";
echo "<div class='list'><img width='16' height='16' src='images/icons/rating.png' alt='o'> <a href='?rating'>Фермеры</a> <span class='title'>(".db_result(db_querll("SELECT COUNT(`id`) FROM `kolhoz_user`"), 0).")</span></div><div class='list'><img width='16' height='16' src='images/icons/rating.png' alt='o'>  <a href='?admins'>Администрация</a></div>";

echo "<br>";



echo "<div class='list'><img width='16' height='16' src='images/icons/search_user.png'> <a href='?search'>Поиск игроков</a></div>";
echo "<div class='list'><img width='16' height='16' src='images/icons/search_guild.png'> <a href='?search_collective'>Поиск колхозов</a></div><br>";
echo "<div class='list'><img width='16' height='16' src='images/icons/chat.png' alt='o'>  <a href='https://vk.com/'>Мы ВКонтакте</a></div>";

echo "</ul></div>";
include_once 'inc/foot.php';
?>