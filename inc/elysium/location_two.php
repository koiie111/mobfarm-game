<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
$planetActions=['product','acceleration','extraction','new_spaceship'];
$planetActionCount=count(array_intersect($planetActions,array_keys($_GET)));
if ($planetActionCount>1) { csrf_check(); http_response_code(400); return; }
$planetActionRequested=$planetActionCount===1;
unset($planetActions,$planetActionCount);
$accel = 25200;
function cp_location_two($count){
return (string)($count+1).str_repeat('0', 16);
}

if(isset($_GET['product'])){
csrf_check();
if(is_numeric($_GET['product'])){
$get_inf = floor($_GET['product']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_loc_rubies` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if($inf_alm['product']!=1){
$uid=(int)$ku['id'];
$planetToken=$_GET['once'] ?? null;
$launched=db_tx(function () use ($uid, $get_inf, $time, $planetToken) {
$user=db_row('SELECT `elysium_open` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'elysium_two:product',$planetToken)) return false;
if ((int)$user['elysium_open']!==1) return false;
if (!wallet_spend($uid, 'rubies', 20000000)) return false;
return db_exec('UPDATE `kolhoz_loc_rubies` SET `product` = 1, `start_time` = ?, `end_time` = ? WHERE `id` = ? AND `id_user` = ? AND `product` != 1', [$time, $time+86400, (int)$get_inf, $uid]) === 1;
});
if (http_response_code()===409) return;
if($launched){header('location:?elysium&location_two'); exit;}
wallet_refresh($ku); err_game('У вас не хватает рубинов.');
}}}}}

elseif(isset($_GET['acceleration'])){
csrf_check();
if(is_numeric($_GET['acceleration'])){
$get_inf = floor($_GET['acceleration']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_loc_rubies` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if(($inf_alm['product']==1)&&(($inf_alm['end_time']-($inf_alm['acceleration']*$accel))>$time)&&($inf_alm['acceleration']!=1)&&(($inf_alm['start_time']+480)<$time)){
$uid=(int)$ku['id'];
$planetToken=$_GET['once'] ?? null;
$accelerated=db_tx(function () use ($uid, $get_inf, $time, $accel, $planetToken) {
$user=db_row('SELECT `elysium_open` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'elysium_two:acceleration',$planetToken)) return false;
if ((int)$user['elysium_open']!==1) return false;
if (!wallet_spend($uid, 'euro', 20)) return false;
return db_exec('UPDATE `kolhoz_loc_rubies` SET `acceleration` = 1 WHERE `id` = ? AND `id_user` = ? AND `product` = 1 AND `end_time` - `acceleration` * ? > ? AND `acceleration` != 1 AND `start_time` + 480 < ?', [(int)$get_inf, $uid, $accel, $time, $time]) === 1;
});
if (http_response_code()===409) return;
if($accelerated){header('location:?elysium&location_two'); exit;}
wallet_refresh($ku); err_game('У вас не хватает евро, требуется 20.');
}}}}}

elseif(isset($_GET['extraction'])){
csrf_check();
if(is_numeric($_GET['extraction'])){
$get_inf = floor($_GET['extraction']);
if($get_inf>=1){
$inf_alm = db_fetch_assoc(db_querll('SELECT * FROM `kolhoz_loc_rubies` WHERE `id` = ?', [(int)$get_inf]));
if($inf_alm && (int)$inf_alm['id_user'] === (int)$ku['id']){
if(($inf_alm['product']==1)&&(($inf_alm['end_time']-($inf_alm['acceleration']*$accel))<=$time)){
require_once 'inc/lib/experience.php';
$rat_mc = experience_universal('1000000000000', get_defined_vars(), isset($dexp));
$uid=(int)$ku['id'];
$planetToken=$_GET['once'] ?? null;
$harvested=db_tx(function () use ($uid, $get_inf, $time, $accel, $rat_mc, $planetToken) {
$user=db_row('SELECT `elysium_open` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'elysium_two:extraction',$planetToken)) return false;
if ((int)$user['elysium_open']!==1) return false;
if (db_exec('UPDATE `kolhoz_loc_rubies` SET `product` = 0, `acceleration` = 0, `start_time` = 0, `end_time` = 0, `results` = `results` + 1 WHERE `id` = ? AND `id_user` = ? AND `product` = 1 AND `end_time` - `acceleration` * ? <= ?', [(int)$get_inf, $uid, $accel, $time]) !== 1) return false;
wallet_add($uid, 'rubies', '300000000000000');
wallet_adjust($uid, 'rating', $rat_mc);
update_mc($rat_mc);
return true;
});
if (http_response_code()===409) return;
if($harvested){
$_SESSION['msg_ns'] = '<img width="16" height="16" src="images/icons/experience.png" alt="o"> Опыт +'.$rat_mc.'<br> <img width="16" height="16" src="images/icons/ruby.png" alt="o"> Рубины +300000000000000';
header('location:?elysium&location_two'); exit;
}
}}}}}

elseif(isset($_GET['new_spaceship'])){
csrf_check();
$uid=(int)$ku['id'];
$planetToken=$_GET['once'] ?? null; $planetLimit=false;
$bought=db_tx(function () use ($uid,$planetToken,&$planetLimit) {
$user=db_row('SELECT `elysium_open` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || !action_token_consume_tx($uid,'elysium_two:new',$planetToken)) return false;
if ((int)$user['elysium_open']!==1) return false;
$count=(int)db_val('SELECT COUNT(*) FROM `kolhoz_loc_rubies` WHERE `id_user` = ?', [$uid]);
if ($count>=5) { $planetLimit=true; return false; }
$price=cp_location_two($count);
if (!wallet_spend($uid, 'rubies', $price)) return false;
if (db_exec('INSERT INTO `kolhoz_loc_rubies` SET `id_user` = ?', [$uid]) !== 1) throw new \RuntimeException('Не удалось создать корабль');
return true;
});
if (http_response_code()===409) return;
if($bought===true){header('location:?elysium&location_two'); exit;}
if(!$planetLimit){wallet_refresh($ku); err_game('У вас не хватает рубинов.');}
}
//===========================

echo '<div class="event"><h1><a href="?elysium">Элизиум</a> / <a href="?elysium&location_two&rand='.random_int(10000,99999).'">Планета Рубинов</a></h1></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";

$sql = db_querll('SELECT * FROM `kolhoz_loc_rubies` WHERE `id_user`="'.$ku['id'].'" ORDER BY `id`');
$sql_sum_strok = db_affected_rows();

if($sql_sum_strok<1 && $planetActionRequested) return;
if($sql_sum_strok<1){
db_querll('INSERT INTO `kolhoz_loc_rubies` SET `id_user`="'.$ku['id'].'"');
header('location:?elysium&location_two'); exit;
}

$planetProductToken=action_token_issue((int)$ku['id'],'elysium_two:product');
$planetAccelerationToken=action_token_issue((int)$ku['id'],'elysium_two:acceleration');
$planetExtractionToken=action_token_issue((int)$ku['id'],'elysium_two:extraction');
$planetNewToken=action_token_issue((int)$ku['id'],'elysium_two:new');
//=================================================
while($sql_array = db_fetch_assoc($sql)){
echo '<li style="color:#447744;">'."\n";
echo '<img width="48" height="48" src="images/admm/anakin_starfighter.png" alt="o" class="portrait"/>'."\n";
echo '<div><span class="title">'.($sql_array['product']!=1?'Автоматическая межпланетная станция</span>':''.(($sql_array['end_time']-($sql_array['acceleration']*$accel))>$time?'Идёт добыча ресурсов</span> <span class="small">(Завершение через '.time_left(($sql_array['end_time']-($sql_array['acceleration']*$accel))-$time).')</span>':'Готов к разгрузке</span>').'').'</div>'."\n";
echo '<div>'."\n";

if($sql_array['product']!=1){
echo '<img width="16" height="16" src="images/admm/1launch.png" alt="o"/> <a href="?elysium&location_two&product='.$sql_array['id'].csrf_q().'&once='.$planetProductToken.'">Произвести запуск корабля</a>'."\n";
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*$accel))>$time)){
if($sql_array['acceleration']!=1){
if(($sql_array['start_time']+480)<$time){
echo '<img width="16" height="16" src="images/admm/recycling_recycle_recyclin-128.png" alt="o"/> <a href="?elysium&location_two&acceleration='.$sql_array['id'].csrf_q().'&once='.$planetAccelerationToken.'">Увеличить скорость</a>'."\n";
} else {echo 'Увеличить скорость через '.time_left(($sql_array['start_time']+480)-$time)."\n";}
} else {echo 'Скорость была увеличена!'."\n";}
}

elseif(($sql_array['product']==1)&&(($sql_array['end_time']-($sql_array['acceleration']*$accel))<=$time)){
echo '<img width="16" height="16" src="images/admm/807000-beacon-light-red.png" alt="o"/> <a href="?elysium&location_two&extraction='.$sql_array['id'].csrf_q().'&once='.$planetExtractionToken.'">Разгрузить корабль</a>'."\n";
}

echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}
//=================================================

if($sql_sum_strok<5){
echo '<li>'."\n";
echo '<img width="48" height="48" src="images/icons/Space_Art.png" alt="o" class="portrait"/>'."\n";
echo '<div><span class="title">Новый корабль</span></div>'."\n";
echo '<div>'."\n";
echo '<img width="16" height="16" src="images/icons/cart.png" alt="o"/> <a href="?elysium&location_two&new_spaceship'.csrf_q().'&once='.$planetNewToken.'">Вызвать корабль</a> за <img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">'.preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', cp_location_two($sql_sum_strok)).' рубинов</span>'."\n";
echo '</div>'."\n";
echo '<div style="clear:both"></div>'."\n";
echo '</li>'."\n";
}


echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;
?>