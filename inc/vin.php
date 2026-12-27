<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id'],$ku['level']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
$vinActions=['product','acceleration','extraction','new_loza'];
$vinActionCount=count(array_intersect($vinActions,array_keys($_GET)));
if ($vinActionCount>1) { csrf_check(); http_response_code(400); return; }
$vinActionRequested=$vinActionCount===1;
unset($vinActions,$vinActionCount);
if($ku['level']<30){
echo "<div class='content'>";
echo "<div class='block'>";
echo"<font color='red'>Виноградник доступен с 30 уровня.</font>";
include_once 'inc/foot.php';
exit;
}
$accel = 25200;
function cp_vin($count){
$result = $count+=1;
return $result*1000;
}

if(isset($_GET['product'])){
csrf_check();
if(is_numeric($_GET['product'])){
$get_inf = floor($_GET['product']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_vin` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if($inf_alm['product']!=1){
$uid=(int)$ku['id'];
$vinToken=$_GET['once'] ?? null;
$bought=db_tx(function () use ($uid, $get_inf, $time, $vinToken) {
$user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'vin:product',$vinToken)) return false;
if ((int)$user['level']<30) return false;
if (!wallet_spend($uid, 'rubies', 20000)) return false;
return db_exec('UPDATE `kolhoz_vin` SET `product` = 1, `start_time` = ?, `end_time` = ? WHERE `id` = ? AND `id_user` = ? AND `product` != 1', [$time, $time+8640, $get_inf, $uid]) === 1;
});
if (http_response_code()===409) return;
if($bought){header('location:?vin'); exit;}
wallet_refresh($ku);
err_game('У вас не хватает рубинов.');
}}}}}

elseif(isset($_GET['acceleration'])){
csrf_check();
if(is_numeric($_GET['acceleration'])){
$get_inf = floor($_GET['acceleration']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_vin` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if(($inf_alm['product']==1)&&(($inf_alm['end_time']-($inf_alm['acceleration']*$accel))>$time)&&($inf_alm['acceleration']!=1)&&(($inf_alm['start_time']+480)<$time)){
$uid=(int)$ku['id'];
$vinToken=$_GET['once'] ?? null;
$accelerated=db_tx(function () use ($uid, $get_inf, $time, $accel, $vinToken) {
$user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'vin:acceleration',$vinToken)) return false;
if ((int)$user['level']<30) return false;
if (!wallet_spend($uid, 'euro', 20)) return false;
return db_exec('UPDATE `kolhoz_vin` SET `acceleration` = 1 WHERE `id` = ? AND `id_user` = ? AND `product` = 1 AND `end_time` - `acceleration` * ? > ? AND `acceleration` != 1 AND `start_time` + 480 < ?', [$get_inf, $uid, $accel, $time, $time]) === 1;
});
if (http_response_code()===409) return;
if($accelerated){header('location:?vin'); exit;}
wallet_refresh($ku);
err_game('У вас не хватает евро, требуется 20.');
}}}}}

elseif(isset($_GET['extraction'])){
csrf_check();
if(is_numeric($_GET['extraction'])){
$get_inf = floor($_GET['extraction']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_vin` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if(($inf_alm['product']==1)&&(($inf_alm['end_time']-($inf_alm['acceleration']*$accel))<=$time)){
require_once 'inc/lib/experience.php';
$rat_mc = experience_universal('100000000000', get_defined_vars(), isset($dexp));
$uid=(int)$ku['id'];
$vinToken=$_GET['once'] ?? null;
$harvested=db_tx(function () use ($uid, $get_inf, $time, $accel, $rat_mc, $vinToken) {
$user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'vin:extraction',$vinToken)) return false;
if ((int)$user['level']<30) return false;
if (db_exec('UPDATE `kolhoz_vin` SET `product` = 0, `acceleration` = 0, `start_time` = 0, `end_time` = 0, `results` = `results` + 1 WHERE `id` = ? AND `id_user` = ? AND `product` = 1 AND `end_time` - `acceleration` * ? <= ?', [$get_inf, $uid, $accel, $time]) !== 1) return false;
wallet_add($uid, 'money', 200000000);
wallet_add($uid, 'rating', $rat_mc);
update_mc($rat_mc);
return true;
});
if (http_response_code()===409) return;
if($harvested){
$_SESSION['msg_ns'] = '<img width="16" height="16" src="images/icons/experience.png" alt="o"> Опыт +'.$rat_mc.'<br> <img width="16" height="16" src="images/icons/money.png" alt="o"> Монеты +200000000';
header('location:?vin'); exit;
}
}}}}}

elseif(isset($_GET['new_loza'])){
csrf_check();
$uid=(int)$ku['id'];
$vinToken=$_GET['once'] ?? null; $vinLimit=false;
$bought=db_tx(function () use ($uid,$vinToken,&$vinLimit) {
$user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'vin:new',$vinToken)) return false;
if ((int)$user['level']<30) return false;
$count=(int)db_val('SELECT COUNT(*) FROM `kolhoz_vin` WHERE `id_user` = ?', [$uid]);
if ($count>=100) { $vinLimit=true; return false; }
$price=cp_vin($count);
if (!wallet_spend($uid, 'euro', $price)) return false;
if (db_exec('INSERT INTO `kolhoz_vin` SET `id_user` = ?', [$uid]) !== 1) throw new \RuntimeException('Не удалось создать место в винограднике');
return true;
});
if (http_response_code()===409) return;
if($bought===true){header('location:?vin'); exit;}
if(!$vinLimit){wallet_refresh($ku); err_game('У вас не хватает евро.');}
}
//===========================

echo '<div class="block"><center><img width="25" height="25" src="images/vinograd.png" alt="o" >    <font color="DarkKhaki">Виноградник</font><img width="25" height="25" src="images/vinograd.png" alt="o" ></center></div>'."\n";
echo '<div class="content"><div class="block">'."\n";

$sql = db_querll('SELECT * FROM `kolhoz_vin` WHERE `id_user`="'.$ku['id'].'" ORDER BY `id`');
$sql_sum_strok = db_affected_rows();

if($sql_sum_strok<1 && $vinActionRequested) return;
if($sql_sum_strok<1){
db_querll('INSERT INTO `kolhoz_vin` SET `id_user`="'.$ku['id'].'"');
header('location:?vin'); exit;
}

$vinProductToken=action_token_issue((int)$ku['id'],'vin:product');
$vinAccelerationToken=action_token_issue((int)$ku['id'],'vin:acceleration');
$vinExtractionToken=action_token_issue((int)$ku['id'],'vin:extraction');
$vinNewToken=action_token_issue((int)$ku['id'],'vin:new');
//=================================================
while($sql_array = db_fetch_assoc($sql)){
echo '<li style="color:#447744;">'."\n";
echo '<img width="50" height="60" src="images/ferma/vin.png" alt="o" class="portrait"/>'."\n";
echo '<div><span class="title">'.($sql_array['product']!=1?'</span>':''.(($sql_array['end_time']-($sql_array['acceleration']*$accel))>$time?'Виноград</span> <span class="small">(Урожай созреет через '.time_left(($sql_array['end_time']-($sql_array['acceleration']*$accel))-$time).')</span>':'Виноград созрел</span>').'').'</div>'."\n";
echo '<div>'."\n";

if($sql_array['product']!=1){
echo '<img width="20" height="20" src="images/ferma/logo_vin.png" alt="o"/> <a href="?vin&product='.$sql_array['id'].csrf_q().'&once='.$vinProductToken.'">Приступить к новому сбору</a>'."\n";
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*$accel))>$time)){
if($sql_array['acceleration']!=1){
if(($sql_array['start_time']+480)<$time){
echo ' <img width="16" height="16" src="images/ferma/ydobrenie.png" alt="o"/> <a href="?vin&acceleration='.$sql_array['id'].csrf_q().'&once='.$vinAccelerationToken.'"> Внести удобрение</a>'."\n";
} else {echo 'Внести удобрение через '.time_left(($sql_array['start_time']+480)-$time)."\n";}
} else {echo''."\n";}
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*$accel))<=$time)){
echo '<img width="20" height="20" src="images/ferma/logo_vin.png" alt="o"/> <a href="?vin&extraction='.$sql_array['id'].csrf_q().'&once='.$vinExtractionToken.'">Собрать урожай</a>'."\n";
}

echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}
//=================================================

if($sql_sum_strok<100){
echo '<li>'."\n";
echo '<img width="50" height="50" src="images/ferma/new_vin.png" alt="o" class="portrait"/>'."\n";
echo '<div><font color="red">Новое место</font></div>'."\n";
echo '<div>'."\n";
echo '<img width="20" height="20" src="images/ferma/logo_vin.png" alt="o"/> <a href="?vin&new_loza'.csrf_q().'&once='.$vinNewToken.'"><font color="#ffe898"> Купить место под виноградную лозу</a> за </font><img width="16" height="16" src="images/euro.png" alt="o"/> <font color="red">'.rating(cp_vin($sql_sum_strok)).' евро</font>'."\n";
echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}

echo'</div>';
echo '<li><a href="?vin_info"><div class="block"><center><img width="20" height="20" src="images/vinograd.png" alt="o">  <font color="DarkKhaki">Информация </font><img width="20" height="20" src="images/vinograd.png" alt="o"> </center> </div></a></li>'."\n";

echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;
?>
