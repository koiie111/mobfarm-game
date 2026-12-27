<?php
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/collective_buildings.php';
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
$buildingKeys = ['soil','irrigate','school','vet','bank','lib','greenhouse'];
$requestedBuildings = array_values(array_filter($buildingKeys, static fn($key) => isset($_GET[$key])));
if (count($requestedBuildings) > 1) {
    if (isset($_GET['level'], $_GET['ok'])) csrf_check();
    http_response_code(400); exit;
}
if (count($requestedBuildings) === 1 && isset($_GET['level'], $_GET['ok'])) {
    csrf_check();
    if (!isset($ct, $mc) || !is_array($ct) || !is_array($mc) || empty($ct['id']) || (int)($mc['id'] ?? 0) !== (int)$ct['id']) { http_response_code(403); exit; }
    $buildingName=$requestedBuildings[0];
    $buildingResult=collective_building_upgrade((int)$ku['id'], (int)$ct['id'], $buildingName, $_GET['once'] ?? null);
    if (http_response_code() === 409) exit;
    if ($buildingResult['status'] === 'ok') {
        header("Location:?collective=$ct[id]&buildings&$buildingName&".passgen());
        exit;
    }
    if ($buildingResult['status'] === 'funds') {
        ct_wallet_sync_snapshot((int)$ct['id'], 'rubies');
        echo no_rubies_ct(max(0, $buildingResult['price']-$mc['rubies']));
    }
}
if(isset($_GET['soil']))
{
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['soil']<20)
{
if($ct['soil']==0)$cena=10000;else $cena=5500;
if($ct['soil']==0)$rating=7500000000;else $rating=100000;
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&soil&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&soil");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Склад удобрений</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Склад удобрений</span> - усиливает эффект удобрителя.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Увеличивает силу удобрителя на 5% за каждый уровень.
</div>
<h3>Например</h3>
<div class="minor">
Удобритель 12-го уровня даёт 280%, 1 уровень склада удобрений даст 280% * 1.05 = 294%, а 10-й уровень склада даст 280% * 1.5 = 420%).
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>7,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['soil']<20)echo "<div><a href='?collective=$ct[id]&buildings&soil&level'>".($ct['soil']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span>";

if($ct['soil']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['soil'].'</span> / <span>20</span><br></div>';

echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['irrigate']))
{
if($ct['irrigate']==0)$cena=10000;else $cena=5500;
if($ct['irrigate']==0)$rating=7500000000;else $rating=1000000;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['irrigate']<20)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&irrigate&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&irrigate");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Оросительная
система</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Оросительная система</span> - система для подвода воды на поля, испытывающие недостаток влаги, и увеличения её запасов в корнеобитаемом слое почвы в целях увеличения плодородия почвы. Орошение является одним из видов мелиорации. Орошение улучшает снабжение корней растений влагой и питательными веществами, снижает температуру приземного слоя воздуха и увеличивает его влажность.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Дает постоянный эффект аналогичный Гидропонике (уровень * 10%).
</div>
</div>
<div class="title">При постройке увеличивает
колхозный опыт на <span>7,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['irrigate']<20)echo "<div><a href='?collective=$ct[id]&buildings&irrigate&level'>".($ct['irrigate']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

if($ct['irrigate']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['irrigate'].'</span> / <span>20</span><br></div>';
echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['school']))
{
if($ct['school']==0)$cena=7000;else $cena=3000;
if($ct['school']==0)$rating=5000000000;else $rating=1000000;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['school']<30)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&school&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&school");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Общеобразовательная школа</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Общеобразовательная школа</span> - учебное заведение для получения среднего образования.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Повышает получаемый базовый опыт колхозников на 100%.<br>
Бонус действует только на колхозников, уровень которых не превышает (25 + уровень школы * 2).
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['school']<30)echo "<div><a href='?collective=$ct[id]&buildings&school&level'>".($ct['school']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

if($ct['school']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['school'].'</span> / <span>30</span><br></div>';

echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['vet']))
{
if($ct['vet']==0)$cena=10000;else $cena=5500;
if($ct['vet']==0)$rating=7500000000;else $rating=0;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['vet']<20)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&vet&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&vet");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Ветеринарная
клиника</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Ветеринарная клиника</span> - клиника для животных.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Увеличивает опыт и доход с животных.<br>
Опыт увеличивается на (уровень * 25%).<br>
Доход увеличивается на (уровень * 10%).
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>7,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['vet']<20)echo "<div><a href='?collective=$ct[id]&buildings&vet&level'>".($ct['vet']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

if($ct['vet']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['vet'].'</span> / <span>20</span><br></div>';
echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['bank']))
{
if($ct['bank']==0)$cena=10000;else $cena=5500;
if($ct['bank']==0)$rating=7500000000;else $rating=0;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['bank']<20)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&bank&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&bank");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Банк</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Банк</span> - финансово-кредитное учреждение, производящее разнообразные виды операций с деньгами и ценными бумагами и оказывающее финансовые услуги правительству, юридическим и физическим лицам.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Даёт дополнительные рубины при покупке (уровень * 5%).
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>7,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['bank']<20)echo "<div><a href='?collective=$ct[id]&buildings&bank&level'>".($ct['bank']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

if($ct['bank']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['bank'].'</span> / <span>20</span><br></div>';
echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['lib']))
{
$cena=10000;
if($ct['lib']==0)$rating=2500000000;else $rating=0;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['lib']==0)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&lib&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&lib");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Библиотека</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Библиотека</span> - архив литературных произведений великих
писателей.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Повышает получаемый базовый опыт всех колхозников на 50%.
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>2,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['lib']==0)echo "<div><a href='?collective=$ct[id]&buildings&lib&level'>Купить</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
if(isset($_GET['greenhouse']))
{
if($ct['greenhouse']==0)$cena=10000;else $cena=5500;
if($ct['greenhouse']==0)$rating=7500000000;else $rating=0;
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1 && $ct['greenhouse']<20)
{
if(isset($_GET['level']))
{
$buildingToken=action_token_issue((int)$ku['id'], 'collective_building:' . (int)$ct['id'] . ':' . $requestedBuildings[0]);
echo podtv("?collective=$ct[id]&buildings&greenhouse&level&ok".csrf_q()."&once=".$buildingToken,"?collective=$ct[id]&buildings&greenhouse");
include_once 'inc/foot.php';
}
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&buildings'>Постройки</a> / Теплица</h1></div>";
echo '<div class="content">
<div class="block">
<div>
<span class="epic">Теплица</span> - защитное сооружение для вашей рассады.
Исходящее от солнца инфракрасное излучение подогревает растения и почву внутри теплицы. Нагретый воздух удерживается внутри сооружения, и ваши растения начинают приносить больше
урожая.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Увеличивает урожай с грядок на (уровень * 20%) + Увеличивает количество банок в погребе.
</div>
</div>
<div class="title">При постройке увеличивает колхозный опыт на <span>7,5</span> млрд.</div>
<div style="clear:both;"></div>';
if(isset($mc) && $mc['id']==$ct['id'] && $mcu['status']==1)if($ct['greenhouse']<20)echo "<div><a href='?collective=$ct[id]&buildings&greenhouse&level'>".($ct['greenhouse']==0?"Купить":"Повысить уровень")."</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$cena</span></span>)</span></div>";

if($ct['greenhouse']>0)echo '<div class="pt">
Текущий уровень: <span class="title">'.$ct['greenhouse'].'</span> / <span>20</span><br></div>';

echo '<div class="pt">
<img width="16" height="16" src="images/icons/guild.png" alt="o"> <a href="?collective='.$ct['id'].'&buildings">Постройки</a>
</div>
</div>';
include_once 'inc/foot.php';
}
$array_buildings=array('soil/Склад удобрений' => $ct['soil'], 'irrigate/Оросительная система' => $ct['irrigate'], 'school/Школа' => $ct['school'], 'vet/Ветеринарная клиника' => $ct['vet'], 'bank/Банк' => $ct['bank'], 'lib/Библиотека' => $ct['lib'], 'greenhouse/Теплица' => $ct['greenhouse']);
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Постройки</h1></div>";
echo '<div class="content">
<div class="block">
<ul>';
foreach($array_buildings AS $key => $value)
{
$post=explode('/',$key);
echo "<li><img width='16' height='16' src='images/icons/guild.png' alt='o'> <a href='?collective=$ct[id]&buildings&$post[0]' class='".($value!=0?'epic':'minor')."'>$post[1]</a> ".($value!=0 && $post[0]!='lib'?"(<span class='title'>$value</span>)":null)."</li>";
}
echo '</ul>
</div>';
include_once 'inc/foot.php';
?>