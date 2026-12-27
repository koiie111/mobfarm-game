<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { if (isset($_GET['shop'])) http_response_code(403); return; }
require_once 'inc/lib/shop_economy.php';
require_once 'inc/lib/action_token.php';
// У этого исторического улучшения нет работающего эффекта и страницы.
if (isset($_GET['shop']) && $_GET['shop'] === 'inkubator') {
    http_response_code(404);
    echo '<div class="content">Раздел недоступен.</div>';
    exit;
}
// У этих старых улучшений отсутствуют страницы и действующие обработчики.
if (isset($_GET['shop']) && in_array($_GET['shop'], [
    'dog', 'sh_cultivator', 'sh_seeder', 'sh_harvester', 'sh_irregate', 'sh_soiler',
], true)) {
    http_response_code(404);
    echo '<div class="content">Раздел недоступен.</div>';
    exit;
}
// Магазин подключён на каждой странице: проверяем только его действия.
if (isset($_GET['shop']) && (
    (isset($_GET['level'], $_GET['ok']))
    || (isset($_GET['sell']) && (
        ($_GET['shop'] === 'workman' && isset($_GET['workmaner']))
        || ($_GET['shop'] === 'trofim' && isset($_GET['trofimok']))
        || ($_GET['shop'] === 'gardener' && isset($_GET['guardok']))
    ))
)) {
    csrf_check();
}
// У старого раздела отдельная колонка может отсутствовать в схеме установки.
if (isset($_GET['shop']) && $_GET['shop'] === 'incubator' && !isset($ku['incubator'])) {
    http_response_code(404);
    echo '<div class="content">Раздел недоступен.</div>';
    exit;
}
if(isset($_GET['shop']) && $_GET['shop']==NULL)
{
?>
<div class="content">

<div>
<ul class="block">
<li><img width="16" height="16" src="images/icons/hydroponics.png" alt="o"> <a class="epic" href="?shop=hydropinics">Гидропоника</a></li>
<li><img width="16" height="16" src="images/icons/scarecrow.png" alt="o"> <a class="epic" href="?shop=scarecrow">Пугало</a></li>
<li><img width="16" height="16" src="images/icons/vetriak.png" alt="o"> <a class="epic" href="?shop=vetriak">Ветряк</a></li>
<!-- <li><img width="16" height="16" src="images/icons/talisman.png" alt="o"> <a class="epic" href="?shop=talisman">Талисман</a></li> -->
</br><li><img width="16" height="16" src="images/icons/flowerbed.png" alt="o"> <a class="epic" href="?shop=flowerbed">Клумба</a></li>

<li><img width="16" height="16" src="images/icons/dig.png" alt="o"> <a class="epic" href="?shop=cultivator">Культиватор</a></li>
<li><img width="16" height="16" src="images/icons/seat.png" alt="o"> <a class="epic" href="?shop=seeder">Сеялка</a></li>
<li><img width="16" height="16" src="images/icons/combine.png" alt="o"> <a class="epic" href="?shop=harvester">Комбайн</a></li>
<li><img width="16" height="16" src="images/icons/orositel.png" alt="o"> <a class="epic" href="?shop=irregate">Ороситель</a></li>
<li><img width="16" height="16" src="images/icons/soil.png" alt="o"> <a class="epic" href="?shop=soiler">Удобритель</a></li>

<br><li><img width="16" height="16" src="images/icons/conveyor.png" alt="o"> <a class="epic" href="?shop=conveyor">Конвейер</a></li>
<li><img width="16" height="16" src="images/icons/plate.png" alt="o"> <a class="epic" href="?shop=fooder">Кормушка</a></li>
<br><li><img width="16" height="16" src="images/fish/fishfooder.png" alt="o"> <a class="epic" href="?shop=f_soiler">Автокормушка</a></li>
<li><img width="16" height="16" src="images/fish/avtopogruz.png" alt="o"> <a class="epic" href="?shop=f_harvester">Автопогрузчик</a></li>
<li><img width="16" height="16" src="images/fish/fish.png" alt="o"> <a class="epic" href="?shop=f_seeder">Инкубатор</a></li>
<li><img width="16" height="16" src="images/fish/fish.png" alt="o"> <a class="epic" href="?shop=f_cultivator">Очиститель</a></li>
<li><img width="16" height="16" src="images/fish/fish.png" alt="o"> <a class="epic" href="?shop=f_irregate">Аэратор</a></li>


<br><li><img width="16" height="16" src="images/icons/clear.png" alt="o"> <a class="epic" href="?shop=cultivator2">Пылесос</a></li>
<li><img width="16" height="16" src="images/icons/recipes.png" alt="o"> <a class="epic" href="?shop=seeder2">Поставилка</a></li>
<li><img width="16" height="16" src="images/icons/combine.png" alt="o"> <a class="epic" href="?shop=harvester2">Комбайн Дон</a></li>



<br><li><img width="16" height="16" src="images/fooder2.png" alt="o"> <a class="epic" href="?shop=fooder2">Удобрыныч</a></li>
<li><img width="16" height="16" src="images/conv2.png" alt="o"> <a class="epic" href="?shop=conveyor2">Трейлер</a></li>
</ul>
<h2>Садовники</h2>
<ul class="block">
<li><img width="16" height="16" alt="o" src="images/icons/malchan.png"> <a class="epic" href="?shop=
gardener&id=1">Молчан</a></li>
<li><img width="16" height="16" alt="o" src="images/icons/kozemir.png"> <a class="epic" href="?shop=
gardener&id=2">Казимир</a></li>
<li><img width="16" height="16" alt="o" src="images/icons/iarilo.png"> <a class="epic" href="?shop=
gardener&id=3">Ярило</a></li>
</ul>
<h2>Работники</h2>
<ul class="block">
<li><img width="16" height="16" alt="o" src="images/icons/fisherman.png"> <a class="epic" href="?shop=trofim">Трофим</a></li>
</ul>
<h2>Разное</h2>
<ul class="block">
<li><img width="16" height="16" src="images/icons/icons.png" alt=""> <a href="?shop=iconka">Иконки</a></li>
</ul>
<?php 
/*
<li><img width="16" height="16" src="images/icons/addition.png" alt="o"> <a href="shop/
additions">Кулинария</a></li>
*/
?>
</ul>
</div>
<?php 
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='hydropinics')
{
include_once 'inc/hydropinics.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='vetriak')
{
include_once 'inc/vetriak.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='scarecrow')
{
include_once 'inc/scarecrow.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='talisman')
{
include_once 'inc/talisman.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='iconka')
{
include_once 'inc/iconka.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='flowerbed')
{
$lr=rl($ku['flowerbed']);
$lrl=$ku['flowerbed']+1;
$lkn=$ku['flowerbed'];
if($ku['flowerbed']==0)$lr=100;
if(isset($_GET['level']) && $lkn<20)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'flowerbed', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=flowerbed"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['flowerbed']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Клумба</span>".($ku['flowerbed']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=flowerbed&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=flowerbed'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/flowerbed.php';
include_once 'inc/foot.php';
}



elseif(isset($_GET['shop']) && $_GET['shop']=='workman')
{
if(!isset($_GET['sell'])){
include_once 'inc/workman.php';
include_once 'inc/foot.php';}
else{
$sell=intval($_GET['sell']);
$tim=intval($_GET['tim'] ?? 0);
$cena=0;
$vrem=0;
if($sell==1 AND $tim==1){$cena=14;$vrem=3600*3;}
if($sell==1 AND $tim==2){$cena=26;$vrem=3600*6;}
if($sell==1 AND $tim==3){$cena=50;$vrem=3600*12;}
if($sell==1 AND $tim==4){$cena=76;$vrem=3600*24;}
if($sell==1 AND $tim==5){$cena=128;$vrem=3600*24*2;}
if($sell==1 AND $tim==6){$cena=166;$vrem=3600*24*3;}

if(isset($_GET['workmaner']))
{
if($cena>0 && shop_hire((int)$ku['id'], 'workman', (int)$sell, (int)$time, (int)$vrem, (int)$cena, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_hire:'.$_GET['shop'].':'.$sell.':'.$tim, $_GET['once'] ?? null)))
{
$_SESSION['msg']='Работница успешно нанята!';
}
else
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $cena-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=workman&id=$sell"); exit;
}else{
echo podtv("?shop=workman&sell=$sell&tim=$tim&workmaner".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_hire:workman:'.$sell.':'.$tim),"?shop=workman&id=$sell");
include_once 'inc/foot.php';
exit;
}
}
}



elseif(isset($_GET['shop']) && $_GET['shop']=='workman')
{
if(!isset($_GET['sell'])){
include_once 'inc/workman.php';
include_once 'inc/foot.php';}
else{
$sell=intval($_GET['sell']);
$tim=intval($_GET['tim'] ?? 0);
$cena=0;
$vrem=0;
if($sell==1 AND $tim==1){$cena=14;$vrem=3600*3;}
if($sell==1 AND $tim==2){$cena=26;$vrem=3600*6;}
if($sell==1 AND $tim==3){$cena=50;$vrem=3600*12;}
if($sell==1 AND $tim==4){$cena=76;$vrem=3600*24;}
if($sell==1 AND $tim==5){$cena=128;$vrem=3600*24*2;}
if($sell==1 AND $tim==6){$cena=166;$vrem=3600*24*3;}

if(isset($_GET['workmaner']))
{
if($cena>0 && shop_hire((int)$ku['id'], 'workman', (int)$sell, (int)$time, (int)$vrem, (int)$cena, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_hire:'.$_GET['shop'].':'.$sell.':'.$tim, $_GET['once'] ?? null)))
{
$_SESSION['msg']='Работница успешно нанята!';
}
else
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $cena-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=workman&id=$sell"); exit;
}else{
echo podtv("?shop=workman&sell=$sell&tim=$tim&workmaner".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_hire:workman:'.$sell.':'.$tim),"?shop=workman&id=$sell");
include_once 'inc/foot.php';
exit;
}
}
}
elseif(isset($_GET['workman']))
{
include_once 'inc/workman.php';
}



elseif(isset($_GET['shop']) && $_GET['shop']=='workman')
{
if(!isset($_GET['sell'])){
include_once 'inc/workman.php';
include_once 'inc/foot.php';}
else{
$sell=intval($_GET['sell']);
$tim=intval($_GET['tim'] ?? 0);
$cena=0;
$vrem=0;
if($sell==1 AND $tim==1){$cena=14;$vrem=3600*3;}
if($sell==1 AND $tim==2){$cena=26;$vrem=3600*6;}
if($sell==1 AND $tim==3){$cena=50;$vrem=3600*12;}
if($sell==1 AND $tim==4){$cena=76;$vrem=3600*24;}
if($sell==1 AND $tim==5){$cena=128;$vrem=3600*24*2;}
if($sell==1 AND $tim==6){$cena=166;$vrem=3600*24*3;}

if(isset($_GET['workmaner']))
{
if($cena>0 && shop_hire((int)$ku['id'], 'workman', (int)$sell, (int)$time, (int)$vrem, (int)$cena, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_hire:'.$_GET['shop'].':'.$sell.':'.$tim, $_GET['once'] ?? null)))
{
$_SESSION['msg']='Работница успешно нанята!';
}
else
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $cena-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=workman&id=$sell"); exit;
}else{
echo podtv("?shop=workman&sell=$sell&tim=$tim&workmaner".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_hire:workman:'.$sell.':'.$tim),"?shop=workman&id=$sell");
include_once 'inc/foot.php';
exit;
}
}
}
 elseif(isset($_GET['trofim']))
{
include_once 'inc/trofim.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='trofim')
{
if(!isset($_GET['sell'])){
include_once 'inc/trofim.php';
include_once 'inc/foot.php';}
else{
$sell=intval($_GET['sell']);
$tim=intval($_GET['tim'] ?? 0);
$cena=0;
$vrem=0;
if($sell==1 AND $tim==1){$cena=14;$vrem=3600*3;}
if($sell==1 AND $tim==2){$cena=26;$vrem=3600*6;}
if($sell==1 AND $tim==3){$cena=50;$vrem=3600*12;}
if($sell==1 AND $tim==4){$cena=76;$vrem=3600*24;}
if($sell==1 AND $tim==5){$cena=128;$vrem=3600*24*2;}
if($sell==1 AND $tim==6){$cena=166;$vrem=3600*24*3;}

if(isset($_GET['trofimok']))
{
if($cena>0 && shop_hire((int)$ku['id'], 'trofim', (int)$sell, (int)$time, (int)$vrem, (int)$cena, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_hire:'.$_GET['shop'].':'.$sell.':'.$tim, $_GET['once'] ?? null)))
{
$_SESSION['msg']='Работник успешно нанят!';
}
else
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $cena-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=trofim&id=$sell"); exit;
}else{
echo podtv("?shop=trofim&sell=$sell&tim=$tim&trofimok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_hire:trofim:'.$sell.':'.$tim),"?shop=trofimok&id=$sell");
include_once 'inc/foot.php';
exit;
}
}
}
elseif(isset($_GET['shop']) && $_GET['shop']=='gardener')
{
if(!isset($_GET['sell'])){
include_once 'inc/gardener.php';
include_once 'inc/foot.php';}
else{
$sell=intval($_GET['sell']);
$tim=intval($_GET['tim'] ?? 0);
$cena=0;
$vrem=0;
if($sell==1 AND $tim==1){$cena=3;$vrem=3600*3;}
if($sell==1 AND $tim==2){$cena=5;$vrem=3600*6;}
if($sell==1 AND $tim==3){$cena=7;$vrem=3600*12;}
if($sell==1 AND $tim==4){$cena=10;$vrem=3600*24;}
if($sell==1 AND $tim==5){$cena=17;$vrem=3600*24*2;}
if($sell==1 AND $tim==6){$cena=22;$vrem=3600*24*3;}

if($sell==2 AND $tim==1){$cena=14;$vrem=3600*3;}
if($sell==2 AND $tim==2){$cena=22;$vrem=3600*6;}
if($sell==2 AND $tim==3){$cena=30;$vrem=3600*12;}
if($sell==2 AND $tim==4){$cena=38;$vrem=3600*24;}
if($sell==2 AND $tim==5){$cena=64;$vrem=3600*24*2;}
if($sell==2 AND $tim==6){$cena=84;$vrem=3600*24*3;}

if($sell==3 AND $tim==1){$cena=63;$vrem=3600*3;}
if($sell==3 AND $tim==2){$cena=108;$vrem=3600*6;}
if($sell==3 AND $tim==3){$cena=140;$vrem=3600*12;}
if($sell==3 AND $tim==4){$cena=192;$vrem=3600*24;}
if($sell==3 AND $tim==5){$cena=296;$vrem=3600*24*2;}
if($sell==3 AND $tim==6){$cena=396;$vrem=3600*24*3;}

if(isset($_GET['guardok']))
{
if($cena>0 && shop_hire((int)$ku['id'], 'gardener', (int)$sell, (int)$time, (int)$vrem, (int)$cena, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_hire:'.$_GET['shop'].':'.$sell.':'.$tim, $_GET['once'] ?? null)))
{
$_SESSION['msg']='Садовник успешно куплен';
}
else
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $cena-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=gardener&id=$sell"); exit;
}else{
echo podtv("?shop=gardener&sell=$sell&tim=$tim&guardok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_hire:gardener:'.$sell.':'.$tim),"?shop=gardener&id=$sell");
include_once 'inc/foot.php';
exit;
}
}
}
elseif(isset($_GET['shop']) && $_GET['shop']=='fooder2')
{
$lr=rl($ku['fooder2']);
$lrl=$ku['fooder2']+1;
$lkn=$ku['fooder2'];
if($ku['fooder2']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'fooder2', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=fooder2"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['fooder2']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Удобрыныч</span>".($ku['fooder2']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=fooder2&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=fooder2'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/fooder2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='conveyor2')
{
$lr=rl($ku['conveyor2']);
$lrl=$ku['conveyor2']+1;
$lkn=$ku['conveyor2'];
if($ku['conveyor2']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'conveyor2', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=conveyor2"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['conveyor2']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Трейлер</span>".($ku['conveyor2']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=conveyor2&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=conveyor2'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/conveyor2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='sponder')
{
$lr=rl($ku['sponder']);
$lr=rl($ku['sponder']); 
$lrl=$ku['sponder']+1; 
$lkn=$ku['sponder'];
if($ku['sponder']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'sponder', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=sponder"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['sponder']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Пруд фильтр</span>".($ku['sponder']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=sponder&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=sponder'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/sponder.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='incubator')
{
$lr=rl($ku['incubator']);
$lrl=$ku['incubator']+1;
$lkn=$ku['incubator'];
if($ku['incubator']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']) && array_key_exists('incubator', $ku))
{
if (!shop_upgrade((int)$ku['id'], 'incubator', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=incubator"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['incubator']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Культиватор</span>".($ku['incubator']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=incubator&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=cultivator'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/incubator.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='catchfish')
{
$lr=rl($ku['catchfish']);
$lr=rl($ku['catchfish']); 
$lrl=$ku['catchfish']+1; 
$lkn=$ku['catchfish'];
if($ku['catchfish']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'catchfish', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=catchfish"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['catchfish']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Рыбоуловитель</span>".($ku['catchfish']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=catchfish&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=catchfish'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/catchfish.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='cultivator')
{
$lr=rl($ku['cultivator']);
$lrl=$ku['cultivator']+1;
$lkn=$ku['cultivator'];
if($ku['cultivator']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'cultivator', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=cultivator"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['cultivator']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Культиватор</span>".($ku['cultivator']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=cultivator&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=cultivator'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/cultivators.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='cultivator2')
{
$lr=rl($ku['cultivator2']);
$lrl=$ku['cultivator2']+1;
$lkn=$ku['cultivator2'];
if($ku
['cultivator2']==0)$lr=10;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'cultivator2', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=cultivator2"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['cultivator2']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Пылесоса</span>".($ku['cultivator']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=cultivator2&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=cultivator2'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/cultivators2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='seeder')
{
$lr=rl($ku['seeder']);
$lrl=$ku['seeder']+1;
$lkn=$ku['seeder'];
if($ku['seeder']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'seeder', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=seeder"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['seeder']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Сеялка</span>".($ku['seeder']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=seeder&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=seeder'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/seeder.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='seeder2')
{
$lr=rl($ku['seeder2']);
$lrl=$ku['seeder2']+1;
$lkn=$ku['seeder2'];
if($ku['seeder2']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'seeder2', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=seeder2"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['seeder2']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Ставилка</span>".($ku['seeder2']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=seeder2&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=seeder2'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/seeder2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='harvester')
{
$lr=rl($ku['harvester']);
$lrl=$ku['harvester']+1;
$lkn=$ku['harvester'];
if($ku['harvester']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'harvester', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=harvester"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['harvester']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Комбайн</span>".($ku['harvester']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=harvester&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=harvester'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/harvester.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='harvester2')
{
$lr=rl($ku['harvester2']);
$lrl=$ku['harvester2']+1;
$lkn=$ku['harvester2'];
if($ku['harvester2']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'harvester2', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=harvester2"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['harvester2']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Комбайн (Дон)</span>".($ku['harvester2']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=harvester2&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=harvester2'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/harvester2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='irregate')
{
$lr=rl($ku['irregate']);
$lrl=$ku['irregate']+1;
if($ku['irregate']==0)$lr=50;
$lkn=$ku['irregate'];
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'irregate', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=irregate"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['irregate']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Ороситель</span>".($ku['irregate']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=irregate&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=irregate'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/irregate.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='soiler')
{
$lr=rl($ku['soiler']);
$lrl=$ku['soiler']+1;
$lkn=$ku['soiler'];
if($ku['soiler']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'soiler', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=soiler"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['soiler']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Удобритель</span>".($ku['soiler']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=soiler&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=soiler'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/soiler.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='conveyor')
{
$lr=rl($ku['conveyor']);
$lrl=$ku['conveyor']+1;
$lkn=$ku['conveyor'];
if($ku['conveyor']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'conveyor', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=conveyor"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['conveyor']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Конвейер</span>".($ku['conveyor']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=conveyor&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=conveyor'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/conveyor.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='fooder')
{
$lr=rl($ku['fooder']);
$lrl=$ku['fooder']+1;
$lkn=$ku['fooder'];
if($ku['fooder']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'fooder', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=fooder"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li><span>".($ku['fooder']==0?"Покупка":"Прокачка")."</span>: <span><span class='epic'>Кормушка</span>".($ku['fooder']>0?", повышение уровня до $lrl":null)."</span><br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=fooder&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=fooder'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/fooder.php';
include_once 'inc/foot.php';
}





//вентиляция
elseif(isset($_GET['shop']) && $_GET['shop']=='f_cultivator')
{
$lr=rl($ku['cultivator_f']);
$lrl=$ku['cultivator_f']+1;
$lkn=$ku['cultivator_f'];
if($ku
['cultivator_f']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'cultivator_f', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=f_cultivator"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'>
<ul class='block'><li><span>".($ku['cultivator_f']==0?"Покупка":"Прокачка")."</span>: <span>
<span class='epic'>Очистителя</span>".($ku['cultivator_f']>0?", повышение уровня до $lrl":null)."</span>
<br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span>
</span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=f_cultivator&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'>
<span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=f_cultivator'>
<span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/f_cultivators.php';
include_once 'inc/foot.php';
}


//запускатель

elseif(isset($_GET['shop']) && $_GET['shop']=='f_seeder')
{
$lr=rl($ku['seeder_f']);
$lrl=$ku['seeder_f']+1;
$lkn=$ku['seeder_f'];
if($ku['seeder_f']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'seeder_f', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=f_seeder"); exit;
}
echo "<ul class='block'><li><span>".($ku['seeder_f']==0?"Вы покупаете":"Прокачка")."</span> <span>
<span class='epic'>Инкубатор</span>".($ku['seeder_f']>0?", повышение уровня до $lrl":null)."</span><br/>
<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span>
</span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=f_seeder&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'>
<span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=f_seeder'>
<span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/f_seeder.php';
include_once 'inc/foot.php';
}


//выловитель
elseif(isset($_GET['shop']) && $_GET['shop']=='f_harvester')
{
$lr=rl($ku['harvester_f']);
$lrl=$ku['harvester_f']+1;
$lkn=$ku['harvester_f'];
if($ku['harvester_f']==0)$lr=100;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'harvester_f', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=f_harvester"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'>
<ul class='block'><li><span>".($ku['harvester_f']==0?"Покупка":"Прокачка")."</span> <span>
<span class='epic'>Автопогрузчик</span>".($ku['harvester_f']>0?", повышение уровня до $lrl":null)."</span><br/>
<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span>
</span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=f_harvester&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'>
<span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=f_harvester'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/f_harvester.php';
include_once 'inc/foot.php';
}

//аэратор
elseif(isset($_GET['shop']) && $_GET['shop']=='f_irregate')
{
$lr=rl($ku['irregate_f']);
$lrl=$ku['irregate_f']+1;
if($ku['irregate_f']==0)$lr=50;
$lkn=$ku['irregate_f'];
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'irregate_f', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=f_irregate"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'><li>
<span>".($ku['irregate_f']==0?"Покупка":"Прокачка")."</span>: <span>
<span class='epic'>Аэратора</span>".($ku['irregate_f']>0?", повышение уровня до $lrl":null)."</span><br/>
<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span>
</span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=f_irregate&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'>
<span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=f_irregate'>
<span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/f_irregate.php';
include_once 'inc/foot.php';
}

//автокормушка
elseif(isset($_GET['shop']) && $_GET['shop']=='f_soiler')
{
$lr=rl($ku['soiler_f']);
$lrl=$ku['soiler_f']+1;
$lkn=$ku['soiler_f'];
if($ku['soiler_f']==0)$lr=50;
if(isset($_GET['level']) && $lkn<12)
{
if(isset($_GET['ok']))
{
if (!shop_upgrade((int)$ku['id'], 'soiler_f', (int)$lkn, (int)$lr, static fn(): bool => action_token_consume_tx((int)$ku['id'], 'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn, $_GET['once'] ?? null)))
{
if (http_response_code()===409) return;
wallet_refresh($ku);
$rm=max(0, $lr-$ku['rubies']);
$_SESSION['no_rubies']=$rm;
}
header("Location:?shop=f_soiler"); exit;
}
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><ul class='block'>
<li><span>".($ku['soiler_f']==0?"Покупка":"Прокачка")."</span> <span>
<span class='epic'>Автокормушка</span>".($ku['soiler_f']>0?", повышение уровня до $lrl":null)."</span>
<br/><span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> 
<span class='title'>$lr</span></span></li><li class='pt'><img alt='o' width='16' height='16' src='images/icons/tick.png'>
<a href='?shop=f_soiler&level&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'shop_upgrade:'.$_GET['shop'].':'.(int)$lkn)."'><span>Да, подтверждаю</span></a></li><li><img alt='o' width='16' height='16' src='images/icons/cross.png'>
<a href='?shop=f_soiler'><span>Нет, отказываюсь</span></a></li></ul>";
}
else include_once 'inc/f_soiler.php';
include_once 'inc/foot.php';
}




elseif(isset($_GET['shop']) && $_GET['shop']=='helicopter' && isset($_GET['1']))
{
include_once 'inc/vert1.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='helicopter' && isset($_GET['2']))
{
include_once 'inc/vert2.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='helicopter' && isset($_GET['3']))
{
include_once 'inc/vert3.php';
include_once 'inc/foot.php';
}
elseif(isset($_GET['shop']) && $_GET['shop']=='helicopter' && isset($_GET['4']))
{
include_once 'inc/vert4.php';
include_once 'inc/foot.php';
}
?>
