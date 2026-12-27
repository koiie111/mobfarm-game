<?php 
if (!isset($ct) || !is_array($ct) || empty($ct['id'])) { http_response_code(404); return; }
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
if ((int)isset($_GET['gaz']) + (int)isset($_GET['arend']) + (int)isset($_GET['buy_place']) > 1) {
    csrf_check(); http_response_code(400); exit;
}
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/hangar_fuel.php';
if (isset($_GET['gaz'], $_GET['ok'])) {
    csrf_check();
    $hangarFuelId=intval($_GET['gaz']);
    $hangarFuelResult=hangar_fuel_refill((int)$ku['id'], (int)$ct['id'], $hangarFuelId, $_GET['once'] ?? null);
    if (http_response_code() === 409) exit;
    if ($hangarFuelResult['status'] === 'funds') {
        ct_wallet_sync_snapshot((int)$ct['id'], 'money');
        if (isset($mc) && is_array($mc)) no_money_ct(max(0,$hangarFuelResult['price']-$mc['money']));
    }
}
if(isset($_GET['gaz']) && !isset($_GET['ok']) && ($heli=db_row("SELECT * FROM `kolhoz_collective_heli` WHERE `id_collective` = ? AND `heli` != '0' AND `id` = ?", [(int)$ct['id'], intval($_GET['gaz'])])) && isset($mc['id'], $mcu['status']) && $mc['id']==$ct['id'] && $mcu['status']<=3)
{
$heli['max_gaz']=250;
if($heli['heli']==1)
{
$heli['name']='Шмель';
}
elseif($heli['heli']==2)
{
$heli['name']='Ястреб';
}
elseif($heli['heli']==3)
{
$heli['max_gaz']=500;
$heli['name']='Дракон';
}
elseif($heli['heli']==4)
{
$heli['max_gaz']=2500;
$heli['name']='Гром';
}
$gaz2=$heli['max_gaz']-$heli['gaz'];
$cena=$gaz2*1000;
$hangarFuelToken=action_token_issue((int)$ku['id'], 'hangar_fuel:' . (int)$ct['id'] . ':' . (int)$heli['id']);
echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span>Заправка вертолёта '.$heli['name'].'-'.$heli['id'].' ('.$gaz2.'т)</span><br/><span>цена</span>: <span><img width="16" height="16" src="images/icons/money.png" alt="o"><span class="title">'.$gaz2.' тыс.</span></span></li><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?collective='.$ct['id'].'&hangar&gaz='.$heli['id'].'&ok'.csrf_q().'&once='.$hangarFuelToken.'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?collective='.$ct['id'].'&hangar"><span>
Нет, отказываюсь</span></a></li></ul>';
include_once 'inc/foot.php';
}
require_once __DIR__ . '/lib/helicopter_rent.php';
if (isset($_GET['arend'])) {
    csrf_check();
    if (filter_var($_GET['arend'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) { http_response_code(400); exit; }
    $rentalToken = $_GET['once'] ?? null;
    helicopter_rent((int)$ku['id'], (int)$ct['id'], (int)$_GET['arend'], (int)$time,
        static fn(): bool => action_token_consume_tx((int)$ku['id'], 'helicopter_rent', $rentalToken));
    if (http_response_code() === 409) exit;
}
require_once __DIR__ . '/lib/hangar_place.php';
if (isset($_GET['buy_place'], $_GET['ok'])) {
    csrf_check();
    $hangarPlaceResult=hangar_place_buy((int)$ku['id'], (int)$ct['id'], (int)$time, $_GET['once'] ?? null);
    if (http_response_code() === 409) exit;
    if ($hangarPlaceResult === 'funds') {
        ct_wallet_sync_snapshot((int)$ct['id'], 'money');
        if (isset($mc) && is_array($mc)) no_money_ct(max(0, 1000000-$mc['money']));
    }
}
if (isset($_GET['buy_place'], $mc, $mcu) && !isset($_GET['ok']) && (int)$mcu['id_user']===(int)$ku['id'] && (int)$mcu['id_collective']===(int)$ct['id'] && (int)$mc['id']===(int)$ct['id'] && (int)$mcu['status']===1) {
    if ($ct['money']>=1000000) {
        $hangarPlaceToken=action_token_issue((int)$ku['id'], 'hangar_place:' . (int)$ct['id']);
        echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?collective='.$ct['id'].'&hangar&buy_place&ok'.csrf_q().'&once='.$hangarPlaceToken.'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?collective='.$ct['id'].'&hangar"><span>Нет, отказываюсь</span></a></li></ul>';
        include_once 'inc/foot.php';
    } else no_money_ct(1000000-$mc['money']);
}
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Ангар</h1></div>
<div class='content'>
<div class='content block'>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$ct[id]' AND `heli` != '0'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_collective_heli` WHERE `id_collective` = '$ct[id]' AND `heli` != '0' ORDER BY `time` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
$post['max_gaz']=250;
if($post['heli']==1)
{
$img='bumblebee1.png';
$post['name']='Шмель';
}
elseif($post['heli']==2)
{
$img='hawk1.png';
$post['name']='Ястреб';
}
elseif($post['heli']==3)
{
$post['max_gaz']=500;
$img='dragon1.png';
$post['name']='Дракон';
}
elseif($post['heli']==4)
{
$post['max_gaz']=2500;
$img='grom1.png';
$post['name']='Гром';
}
echo "<li><span>\n
<img width='64' height='64' src='images/$img' alt='o' class='portrait'>\n
<ul>\n
<li><span class='epic'><span>".hsc($post['name'])."</span>-<span>$post[id]</span></span></li>\n
<li>Топливо: <span>$post[gaz]</span>/<span>$post[max_gaz]</span>т\n
</li>\n";
$arend=db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective_ahlist` WHERE `id_user` = '$ku[id]' AND `heli` = '$post[heli]'"));
if(($post['heli']==4 && $post['gaz']>=25 || $post['heli']<=3 && $post['gaz']>=10) && isset($mc) && $mc['id']==$ct['id'])
{
echo "<li>\n";
if(!$arend || $arend['time']<$time)
{
if (!isset($rentalPageToken)) $rentalPageToken = action_token_issue((int)$ku['id'], 'helicopter_rent');
echo "<a href='?collective=$ct[id]&hangar&arend=$post[id]&page=$page".csrf_q()."&once=$rentalPageToken'><span>Вызвать себе</span></a>";
}
else echo "Вызов будет доступен через <span>".time_left($arend['time']-$time)."</span>\n";
echo "</li>\n";
}
if($post['gaz']<$post['max_gaz'] && isset($mc['id'], $mcu['status']) && $ct['id']==$mc['id'] && $mcu['status']<=3)echo "<a href='?collective=$ct[id]&hangar&gaz=$post[id]'><span>Заправить</span></a>";
echo "</ul>\n
<div style='clear:both'></div>\n
</span></li>\n";
}
if ($k_page>1)str("?collective=$ct[id]&hangar&",$k_page,$page); // Вывод страниц

$count_heli=db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$ct[id]' AND `heli` != '0'"),0);
$count_places=db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$ct[id]'"),0);
?>
<div>
<img width='64' height='64' src='images/heli_place2.png' alt='o' class='portrait'>
<ul>
<li>Площадки: <span class="title"><?php  echo $count_heli;?></span>/<span class="title"><?php  echo $count_places;?></span></li>
<?php 
if(isset($mc['id'], $mcu['status']) && $mcu['status']==1 && $mc['id']==$ct['id'])echo "<li><a href='?collective=$ct[id]&hangar&buy_place'>Купить площадку</a></li>";
?>
</ul>
<div style="clear:both"></div>
</div>
<div>
<img width="64" height="64" src="images/station.png"
alt="o" class="portrait">
<ul>
<li><a href="?collective=<?php  echo $ct['id'];?>&station">Заправка</a></li>
</ul>
<div style="clear:both"></div>
</div>
<ul>
<li><a href="?shop=helicopter&1">Купить "Шмель"</a></li>
<li><a href="?shop=helicopter&2">Купить "Ястреб"</a></li>
<li><a href="?shop=helicopter&3">Купить "Дракон"</a></li>
<li><a href="?shop=helicopter&4">Купить "Гром"</a></li>
</ul>
<div class="minor pt">
Ангар - колхозная постройка для управления вертолётами.<br/>
Вертолёты летают на фермы к колхозникам и оставляют бонусы, увеличивающие результативность грядок и загонов фермера!<br>Подробности читайте в описании вертолётов.
</div>
</div>
<?php 
include_once 'inc/foot.php';
?>
