<?php
if (!isset($mc, $mcu) || !is_array($mc) || !is_array($mcu) || empty($mc['id'])) {
    http_response_code(404);
    echo '<div class="content">Колхоз недоступен.</div>';
    return;
}
?>
<div class="event"><h1>
<?php  echo hsc($mc['name']); ?>
</h1></div>
<div class="content">
<div class="content block">
<div>
<a target="_blank" href="images/kolhoz310.jpg"><img src="images/kolhoz310.jpg" alt="kolhoz"></a>
</div>
<ul class="minor">
<li>Уровень: <span class="title">
<?php  echo $mc['level']; ?>
</span></li>
<li>Опыт: <span class="title"><?php  echo rating($mc['rating']); ?></span>/<span>
<?php 
$rating_need=pow(2.71,$mc['level']+1)*1000;
echo rating($rating_need);
?>
</span></li>
<li>Механизация: <span class="title"><?php 
echo $mc['tehnika'];?></span><span>(<span><?php  $pr_meh=round($mc['tehnika']/20,2);echo $pr_meh;?></span>%)</span></li>
<!--<li>Кулинарное мастерство: <span class="title"><?php  $kichen_rating=14406;echo $kichen_rating;?></span></li>--!>
</ul>
<?php 
if($mcu['status']<=3 && $mc['titleText']==NULL || $mc['titleText']!=NULL)echo "<div><h3>Объявление</h3><div><ul>";
if($mcu['status']<=3 && isset($_GET['titleText']))
{
if(isset($_POST['titleText']) && strlen2($_POST['titleText'])<=64)
{
db_querll("UPDATE `kolhoz_collective` SET `titleText` = ?, `titleText_user` = '$ku[id]', `titleText_time` = '$time' WHERE `id` = '$mc[id]'", [(string)$_POST['titleText']]);
header("Location:?mycollective"); exit;
}
else echo "<form method='post'>".csrf_field()."<div><label for='titleText'>Текст объявления:</label></div>\n
<div><textarea id='titleText' class='wide' rows='2' name='titleText'>".hsc($mc['titleText'])."</textarea></div>\n
<input type='submit' value='Сохранить'>\n
</form>\n";
}
if($mc['titleText']!=NULL)
{
$uk=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$mc[titleText_user]'"));
echo "<li><span>";
if ($uk) {
    echo on_k($uk['id'])." <a class='' href='?user=$uk[id]'><span>".nc($mc['titleText_user'])."</span></a>";
} else {
    echo "Удалённый игрок";
}
echo " <span class='minor'>".vremja($mc['titleText_time'])."<span></span></span></span></li>";
echo "<li><span class='title'><p>".output_text($mc['titleText'])."</p></span></li>";
}
if($mcu['status']<=3 && !isset($_GET['titleText']))echo "<li><a".($mc['titleText']!=NULL?" class='minor'":null)." href='?mycollective&titleText'>".($mc['titleText']!=NULL?"изменить":"Дать объявление")."</a></li>";
if($mcu['status']<=3 && $mc['titleText']==NULL || $mc['titleText']!=NULL)echo "</ul></div>";
?>
<div></div>
</div>
<h3>Здания</h3>
<ul>
<li><img width="16" height="16" src="images/icons/favorite.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id']; ?>&selsovet">Сельсовет</a> <span class="minor">(<span><?php  echo $mc['users'];?></span>/<span><?php  echo $mc['users_max'];?></span>)</span> <span class="minor small">Чат, колхозники, рейтинги, история колхоза.</span></li>
<?php 
$count_max=$mc['level']*10;
$time_rubies=($count_max?floor(86400/$count_max):0);
$time_mezh=$time-$mc['time_obmen'];
$count_rubies=($time_rubies?floor($time_mezh/$time_rubies):0);
if($count_rubies>$count_max)$count_rubies=$count_max;
?>
<li><img width="16" height="16" src="images/icons/guild_flowerbed.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id'];?>&flowerbed">Цветник</a>
<?php 
if($mc['flowerbed']==1)
{
echo '<span class="minor">(<span>';
$count_flowerbed=$count_rubies;
echo $count_flowerbed;
echo '</span>/<span>';
echo $mc['flowerbed_max'];
echo '</span>)</span>';
}
?>
 <span class="small minor">Обмен колхозных монет на рубины.</span></li>

<li><img width="16" height="16" src="images/icons/forum.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id'];?>&club">Дом культуры</a></span> <span class="small minor">Колхозные форумы.</span></li>
<?php 
echo "<li><img width='16' height='16' src='images/icons/mails.png' alt='o'> ".($mcu['status']<=3?"<a class='epic' href='?collective=$mc[id]&mailing'>":"<span class='epic'>")."Почтамт".($mcu['status']<=3?"</a>":"</span>")."".($mcu['status']>3?" <span class='small minor'>(доступно начиная с агронома)</span>":null)." <span class='small minor'>Рассылка жителям колхоза.</span></li>";
?>
<li><img width="16" height="16" src="images/icons/kassa.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id'];?>&cash">Касса</a> <span class="minor"><span><img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title"><?php  echo $mc['rubies'];?></span></span> <span><img width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title"><?php  echo $mc['money'];?></span></span></span> <span class="small minor">Пополнение кассы, рейтинги плательщиков.</span></li>

<?php 
echo "<li><img width='16' height='16' src='images/icons/tax.png' alt='o'> ".($mcu['status']==1?"<a class='epic' href='?collective=$mc[id]&nalog'>":"<span class='epic'>")."Налоговая".($mcu['status']==1?"</a>":"</span>")."".($mc['nalog']>0?" <span class='minor'><span>$mc[nalog]</span>%</span>":null)." <span class='small minor'>Колхозный налог на монеты.</span></li>";
?>
<li><img width="16" height="16" src="images/icons/hangar.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id'];?>&hangar">Ангар</a> <span class="minor">(<span><?php  echo db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '1'"),0);?></span>, <span><?php  echo db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '2'"),0);?></span>, <span><?php  echo db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '3'"),0);?></span>, <span><?php  echo db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '4'"),0);?></span>)</span> <span class="small minor">Колхозные вертолеты.</span></li>


<li><img width="16" height="16" src="images/icons/buildings.png" alt="o"> <a class="epic" href="?collective=<?php  echo $mc['id'];?>&buildings">Постройки</a></li>

</ul>
</div>
<?php 
include_once 'inc/foot.php';
?>