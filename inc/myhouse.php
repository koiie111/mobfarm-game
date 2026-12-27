<?php
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
if(isset($_GET['mypet']))
{
echo "<div class='event'><h1>Мой питомец</h1></div><div class='content'><div class='content block'>";

if(file_exists('images/ava_pet/'.$ku['id'].'.png'))
{
echo "Фото питомца:<br><a href='images/ava_pet/$ku[id].png' target='_blank'><img width='45%' src='images/ava_pet/$ku[id].png'></a><br>";
}
echo "Питомец:<br>";
if((int)$ku['mypet']==0)
{
echo "На вашей ферме нет питомца! <a href='?mypet'>Купить</a>";
}
if((int)$ku['mypet']==1)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/1.png'>";

}
if((int)$ku['mypet']==2)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/2.png'>";

}
if((int)$ku['mypet']==3)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/3.png'>";

}
if((int)$ku['mypet']==4)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/4.png'>";

}
if((int)$ku['mypet']==5)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/5.png'>";

}
if((int)$ku['mypet']==6)
{
echo "<font color='#7CFC00'>Имя питомца:</font> <span>".(($ku['nick_pet'] ?? '')===''?'<font color="#ffffff"> - </font>':hsc($ku['nick_pet']))."</span><br>";
echo "<img width='72' height='72' alt='' src='images/mypet/6.png'>";
}



echo "</div>";
include_once 'inc/foot.php';
}
echo "<div class='event'><h1>Мой дом</h1></div>";
echo "<div class='content block'>";
echo "<center><img src='images/house.png' alt='Дом'></center><hr>";
echo "<a href='?myhouse&mypet'><div class='list'><img src='images/icons/animal.png' width='16' height='16' alt=''> Мой питомец </div></a>";


include_once 'inc/foot.php';

?>