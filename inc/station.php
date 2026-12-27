<?php 
if (!isset($ct['id'])) { http_response_code(404); return; }
if(isset($_GET['buy'],$mcu,$mc) && $mcu['status']==1 && $mc['id']==$ct['id'] && $mc['station']==0)
{
$rating=5000000000;
$cena=10000;
if($mc['rubies']>=$cena)
{
if(isset($_GET['ok']))
{
csrf_check();
$bought=db_tx(static function () use ($mc, $cena, $rating): bool {
    if (!ct_wallet_spend((int)$mc['id'], 'rubies', (int)$cena)) return false;
    if (db_exec("UPDATE `kolhoz_collective` SET `station` = '1' WHERE `id` = ? AND `station` = '0'", [$mc['id']]) !== 1) return false;
    ct_wallet_add((int)$mc['id'], 'rating', (int)$rating);
    return true;
});
if ($bought) $mc['station']=$ct['station']=1;
else { ct_wallet_sync_snapshot((int)$mc['id'], 'rubies'); ct_wallet_sync_snapshot((int)$mc['id'], 'rating'); }
}
else
{
echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?collective='.$ct['id'].'&station&buy&ok'.csrf_q().'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?collective='.$ct['id'].'&station"><span>
Нет, отказываюсь</span></a></li></ul>';
include_once 'inc/foot.php';
}
}
else no_rubies_ct($cena-$ct['rubies']);
}
?>
<div class="event"><h1><a href="?collective=<?php  echo $ct['id'];?>"><?php  echo hsc($ct['name']);?></a> / Заправка</h1></div>
<div class="content">
<div class="content block">
<div>
<img width="64" height="64" src="images/station.png" alt="o" class="portrait">
<span class="epic">Заправка</span> - вертолётная заправочная станция. Топливозаправщик заправит технику
традиционными сортами углеводородного топлива - бензином или авиакеросином.<br>
На заправке круглосуточно обслуживаются колхозные вертолеты, заправляются по мере необходимости,
расходуя монеты из кассы колхоза.
</div>
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Круглосуточная дозаправка вертолётов, у которых осталось меньше 10% топлива.<br>
Вклад в механизацию колхоза увеличивается путем удвоения вклада от механизации колхозников.<br>
Постройка Заправки увеличивает колхозный опыт на 5 млрд.
</div>
<div class="pt">
<?php 
if($ct['station']==1)
{
echo "Автоматическая заправка: <span>включена</span>";
}
else
{
echo "<span>
<img width='16' height='16' src='images/icons/tick.png' alt='o'><span>".(isset($mc,$mcu) && $mc['id']==$ct['id'] && $mcu['status']==1?"<a href='?collective=$ct[id]&station&buy'>":null)."<span>Построить заправку</span>".(isset($mc,$mcu) && $mc['id']==$ct['id'] && $mcu['status']==1?"</a>":null)."</span> <span class='minor'>(<span>Стоимость</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>10 тыс.</span></span>)</span></span>";
}
?>
</div>
<div class='pt minor'>
Строить заправку могут только председатели колхоза за счет средств из колхозной кассы.
</div>
<div class="pt">
<img width="16" height="16" src="images/icons/heli4n.png" alt="o">
<a href="?collective=<?php  echo $ct['id'];?>&hangar">В ангар</a>
</div>
</div>
<?php 
include_once 'inc/foot.php';
?>