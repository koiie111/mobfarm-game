<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once 'inc/lib/paseka.php';
require_once 'inc/lib/action_token.php';
$payment_alm_otvet = '';
$new_belt_otvet = '';
$pasekaActions=['new_belt','payment_alm','processing','product','acceleration','extraction'];
$pasekaSelected=0;
foreach ($pasekaActions as $pasekaAction) if (isset($_GET[$pasekaAction])) $pasekaSelected++;
if ($pasekaSelected>1) { csrf_check(); http_response_code(400); exit; }
if($ku['level']<30){
echo '<div class="event"><h1>Пасека</h1></div>'."\n";
echo '<div class="content"><div class="block">'."\n";
echo '<h3>Пасека доступна с 30-го уровня.</h3>'."\n";
echo 'Здесь можно собирать мёд. <br/>'."\n";
echo 'И это только начало! <img src="images/smiles/super.gif" alt="o"/>'."\n";
echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;
} else {
$config_alma_price = 3; // Ключей за 3 дня
$time = time();

// Оплата и доплата на 3 дня
if(isset($_GET['payment_alm'])){
csrf_check();
if (paseka_pay((int)$ku['id'], $time, $_GET['once'] ?? null)) {
    header('location:?paseka');
    exit;
}
if (http_response_code() === 409) exit;
else {$payment_alm_otvet = '<span class="title">У вас не хватает ключей.</span><br/>' . "\n";}
}

if(isset($_GET['new_belt'])){
csrf_check();
if (paseka_buy_hive((int)$ku['id'], $time, $_GET['once'] ?? null)) { header('location:?paseka'); exit; }
if (http_response_code() === 409) exit;
else $new_belt_otvet = '<li><span class="title">Не удалось купить улей.</span></li><br/>' . "\n";
}

$pasekaPayToken = action_token_issue((int)$ku['id'], 'paseka_pay');
if(!($ku['paseka_time']>$time)){

echo '<div class="event"><h1>Пасека</h1></div>'."\n";
echo '<div class="content"><div class="block">'."\n";
echo $payment_alm_otvet;
echo 'Чтобы пасека заработала, оплатите труд работников.<br/>';
echo 'Три дня работы стоят '.$config_alma_price.' ключа.<br/>'."\n";
echo ($ku['zkl']>=$config_alma_price?' - <a href="?paseka&payment_alm&once='.$pasekaPayToken.csrf_q().'">Произвести оплату?</a> <img src="images/smiles/kofe.gif" alt="o"/>':' - У вас не хватает ключей для оплаты. <img src="images/smiles/stop.gif" alt="o"/>')."\n";
echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;

} else {

if(isset($_GET['processing'])&&($ku['med']>=1)){
echo '<div class="event"><h1>Продажа мёда</h1></div><div class="content block">Продажа мёда пока недоступна. Попробуйте позже.</div>';
include_once('inc/foot.php');
exit;

} else {
//===========================
if(isset($_GET['product'])){
csrf_check();
if (is_numeric($_GET['product']) && (int)$_GET['product'] >= 1) {
    if (paseka_hive_action((int)$ku['id'], (int)$_GET['product'], 'product', $time, $_GET['once'] ?? null)) { header('location:?paseka'); exit; }
    elseif (http_response_code() === 409) exit;
    else $new_belt_otvet = '<li><span class="title">Не удалось запустить улей.</span></li><br/>' . "\n";
}
}
elseif(isset($_GET['acceleration'])){
csrf_check();
if (is_numeric($_GET['acceleration']) && (int)$_GET['acceleration'] >= 1) {
    if (paseka_hive_action((int)$ku['id'], (int)$_GET['acceleration'], 'acceleration', $time, $_GET['once'] ?? null)) { header('location:?paseka'); exit; }
    elseif (http_response_code() === 409) exit;
    else $new_belt_otvet = '<li><span class="title">Не удалось подкормить улей.</span></li><br/>' . "\n";
}
}

elseif(isset($_GET['extraction'])){
csrf_check();
if (is_numeric($_GET['extraction']) && (int)$_GET['extraction'] >= 1 && paseka_extract((int)$ku['id'], (int)$_GET['extraction'], $time, isset($dexp), get_defined_vars(), $_GET['once'] ?? null)) { header('location:?paseka'); exit; }
if (http_response_code() === 409) exit;
}

//===========================

echo '<div class="event"><h1><a href="?paseka&rand='.random_int(10000,99999).'">Пасека</a></h1></div>'."\n";
echo '<div class="content"><div class="block">'."\n";
echo $payment_alm_otvet;
echo '<li><img width="18" height="18" src="images/icons/time.png" alt="o"/> Работа оплачена на <span class="title">'.time_left($ku['paseka_time']-$time).'</span> <a href="?paseka&payment_alm&once='.$pasekaPayToken.csrf_q().'">Оплатить</a> ещё на <span class="title">3</span> дня?</li>'."\n";
if($ku['med']>=1){
echo '<li><img width="16" height="16" src="images/icons/honey.png" alt="o"/> У вас <span class="title">'.$ku['med'].'</span> л мёда. Отправиться на <a href="?paseka&processing"><span class="title">продажу</span></a>?</li>'."\n";
} else {echo '<li><img width="16" height="16" src="images/icons/honey.png" alt="o"/> У вас пока нет мёда для продажи!</li>'."\n";}
echo '</div></div>'."\n";
echo '<div class="content"><div class="block">'."\n";
echo $new_belt_otvet;

$pasekaHiveToken=action_token_issue((int)$ku['id'], 'paseka_hive');
$sql = db_query('SELECT * FROM `kolhoz_paseka_belts` WHERE `id_user`="'.$ku['id'].'" ORDER BY `id`');
$sql_sum_strok = db_affected_rows();

if($sql_sum_strok<1){
paseka_ensure_hive((int)$ku['id']);
header('location:?paseka'); exit;
}

//=================================================
while($sql_array = db_fetch_assoc($sql)){
echo '<li style="color:#447744;">'."\n";
echo '<img width="48" height="48" src="images/hive.png" alt="o" class="portrait"/>'."\n";
echo '<div><span class="title">'.($sql_array['product']!=1?'Улей</span>':''.(($sql_array['end_time']-($sql_array['acceleration']*21600))>$time?'Идёт сбор мёда</span> (Завершение через '.time_left(($sql_array['end_time']-($sql_array['acceleration']*21600))-$time).')':'Готов к извлечению</span>').'').'</div>'."\n";
echo '<div>'."\n";

if($sql_array['product']!=1){
echo '<img width="16" height="16" src="images/admm/graphite.png" alt="o"/> <a href="?paseka&product='.$sql_array['id'].'&once='.$pasekaHiveToken.csrf_q().'">Запустить пчёл</a>'."\n";
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*21600))>$time)){
if($sql_array['acceleration']!=1){
if(($sql_array['start_time']+480)<$time){
echo '<img width="16" height="16" src="images/admm/energy_alm.png" alt="o"/> <a href="?paseka&acceleration='.$sql_array['id'].'&once='.$pasekaHiveToken.csrf_q().'">Подкормить</a>'."\n";
} else {echo 'Подкормить '.time_left(($sql_array['start_time']+480)-$time)."\n";}
} else {echo 'Вы подкормили!'."\n";}
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*21600))<=$time)){
echo '<img width="16" height="16" src="images/icons/honey.png" alt="o"/> <a href="?paseka&extraction='.$sql_array['id'].'&once='.$pasekaHiveToken.csrf_q().'">Извлечь мёд</a>'."\n";
}

echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}
//=================================================

if($sql_sum_strok<100){
echo '<li>'."\n";
echo '<img width="48" height="48" src="images/admm/new_belt.png" alt="o" class="portrait"/>'."\n";
echo '<div><span class="title">Купить Улей</span></div>'."\n";
echo '<div>'."\n";
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_paseka_belts` WHERE `id_user` = '$ku[id]'"),0)<10) {
$pasekaBuyToken=action_token_issue((int)$ku['id'], 'paseka_buy_hive');
echo '<img width="16" height="16" src="images/icons/cart.png" alt="o"/> <a href="?paseka&new_belt&once='.$pasekaBuyToken.csrf_q().'">Купить</a> за <img width="16" height="16" src="images/euro.png" alt="o"/> <span class="title"> евро</span>'."\n";
}
echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}

echo '<br/>'."\n";
echo '<li><span class="title">Внимание!</span> Обязательно прочесть <a href="?paseka&info"><span class="title">руководство</span></a>.</li>'."\n";
echo '<li>Дабы избежать лишних вопросов и недоразумений.</li>'."\n";
if(isset($_GET['info'])){
echo "<li class='ptm minor'>1. Операция <span class='title'>".'"Запустить пчёл"'."</span> стоит <img src='images/icons/ruby.png' alt='o'/> <span class='title'>200</span> рубинов.</li>"."\n";
echo "<li class='ptm minor'>2. Операция <span class='title'>".'"Подкормить"'."</span> стоит <img src='images/icons/ruby.png' alt='o'/> <span class='title'>100</span> рубинов и сокращает время сбора мёда на <span class='title'>6 часов.</span></li>"."\n";
echo "<li class='ptm minor'>3. Операция <span class='title'>".'"Извлечь мёд"'."</span> приносит <img width='16' height='16' src='images/icons/honey.png' alt='o'/> <span class='title'>1</span> литр мёда и <img src='images/icons/experience.png' alt='o'/> <span class='title'>100 млн</span> опыта.</li>"."\n";
}

echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;
}
}
}
?>