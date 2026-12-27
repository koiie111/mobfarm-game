<?php 
require_once __DIR__ . '/../inc/lib/plant_availability.php';
include_once dirname(__FILE__).'/guard.php';
require_once __DIR__ . '/../inc/lib/worker_experience.php';
require_once dirname(__FILE__).'/../inc/lib/manual_harvest.php';
$time=time();
require_once __DIR__ . '/../inc/bootstrap.php';
bootstrap_cli();
$x=db_query("SELECT * FROM `kolhoz_user` WHERE `gardener` = '3' AND `garden_time` > '$time' ");
while($ku=db_fetch_array($x))
{
include __DIR__ . '/tehnika.php';
/////вскопать//////
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator` = '0'"),0)!=0)
{
$rat=worker_experience((string)1, get_defined_vars(), 'cultivator_act', false);
$uid=(int)$ku['id'];
db_tx(function () use ($uid, $time, $rat) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
$q=db_query("SELECT * FROM `kolhoz_ground` WHERE `id_user` = '$uid' AND `id_plant` = '0' AND `time` <= '$time' AND `cultivator` = '0'");
$vc=0;
while($post=db_fetch_array($q)) {
$changed=db_exec('UPDATE `kolhoz_ground` SET `cultivator` = \'1\' WHERE `id` = ? AND `id_user` = ? AND `id_plant` = 0 AND `time` <= ? AND `cultivator` = \'0\'', [(int)$post['id'], $uid, $time]);
if($changed < 0) throw new RuntimeException('Не удалось вскопать грядку');
if($changed !== 1) continue;
wallet_adjust($uid, 'rating', $rat);
$vc++;
}
if($vc>0) update_mc(experience_multiply($rat,$vc));
return true;
});
}
/////////посадить////////////////
if(farm_can_plant((int)$ku['last_plant']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND `cultivator` = '1'"),0)!=0)
{
$plant=db_fetch_array(db_query("SELECT * FROM `kolhoz_plant` WHERE `id` = '$ku[last_plant]'"));
$cg=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0'"),0);
$mon=($plant['cena']/100)*($seeder_act_skid ?? 0);
$money=floor($plant['cena']-$mon);
$sc=$money*$cg;
$rat=worker_experience((string)$plant['rating'], get_defined_vars(), 'seeder_act', false);
if(isset($mc, $gos['id_plant'], $gos['type']) && $gos['id_plant']==$plant['id'] && $gos['type']=='rating')$rat=experience_multiply($rat,2);
$uid=(int)$ku['id'];
db_tx(function () use ($uid, $plant, $time, $money, $rat) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
$grounds=db_all('SELECT `id` FROM `kolhoz_ground` WHERE `id_user` = ? AND `id_plant` = 0 AND `cultivator` = \'1\' FOR UPDATE', [$uid]);
if (!$grounds) return false;
$count=(int)db_val('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = ? AND `id_plant` = 0', [$uid]);
$cost=(int)($money*$count);
if ($cost > 0 && !wallet_spend($uid, 'money', $cost)) return false;
$vc=0;
foreach($grounds as $post) {
$changed=db_exec('UPDATE `kolhoz_ground` SET `id_plant` = ?, `time_soil` = ?, `time_water` = ?, `soil` = \'0\', `time` = ? WHERE `id` = ? AND `id_user` = ? AND `id_plant` = 0 AND `cultivator` = \'1\'', [(int)$plant['id'], $time+$plant['time_soil'], $time+120, $time+$plant['time'], (int)$post['id'], $uid]);
if ($changed !== 1) throw new RuntimeException('Не удалось посадить растение');
$vc++;
}
$orat=experience_multiply($rat,$vc);
if($orat != 0) wallet_adjust($uid, 'rating', $orat);
update_mc($orat);
return true;
});
}
////////полить///////
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` != '0' AND (`time_water` = '$time' OR `time_water` < '$time') AND `time` > '$time' AND (`soil` = '0' AND `time_soil` > '$time' OR `soil` = '1')"),0)!=0)
{
$nt=1800;
$rat=worker_experience((string)5, get_defined_vars(), 'irregate_act', true);
$ntt=15*60;
$ntt_hp_act=0;
$ntt_mc_hp_act=0;
if(isset($hp_act))$ntt_hp_act=(($ntt/100)*$hp_ps);
if(isset($mc_hp_act))$ntt_mc_hp_act=(($ntt/100)*$mc_hp_ps);
$ntt=$ntt_hp_act+$ntt_mc_hp_act;
if(isset($irregate_act))
{
$nt=$nt-($irregate_act_mnp*60);
$ntt=$ntt+($irregate_act_m*60);
}
$uid=(int)$ku['id'];
db_tx(function () use ($uid, $time, $nt, $ntt, $rat) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
$q2=db_query("SELECT * FROM `kolhoz_ground` WHERE `id_user` = '$uid' AND `id_plant` != '0' AND `time_water` <= '$time' AND `time` > '$time' AND (`soil` = '0' AND `time_soil` > '$time' OR `soil` = '1')");
$vc=0;
while($post=db_fetch_array($q2))
{
$changed=db_exec("UPDATE `kolhoz_ground` SET `time_water` = ?, `time` = `time` - ? WHERE `id` = ? AND `id_user` = ? AND `id_plant` != 0 AND `time_water` <= ? AND `time` > ? AND (`soil` = '0' AND `time_soil` > ? OR `soil` = '1')", [$time+$nt, $ntt, (int)$post['id'], $uid, $time, $time, $time]);
if($changed < 0) throw new RuntimeException('Не удалось полить грядку');
if($changed !== 1) continue;
wallet_adjust($uid, 'rating', $rat);
$vc++;
}
if($vc>0){
if(db_exec('UPDATE `kolhoz_user` SET `vodoley` = CAST(`vodoley` AS SIGNED) + ? WHERE `id` = ?', [$vc, $uid]) < 0) throw new RuntimeException('Не удалось записать полив');
update_mc(experience_multiply($rat,$vc));
}
return true;
});
}
//////////удобрить///////////
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `soil` = '0' AND (`time_soil` = '$time' OR `time_soil` < '$time') AND `id_plant` != '0' AND `time` > '$time'"),0)!=0)
{
$soil=db_fetch_array(db_query("SELECT * FROM `kolhoz_soil` WHERE `id` = '$ku[last_soil]'"));
$cg=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `soil` = '0' AND (`time_soil` = '$time' OR `time_soil` < '$time') AND `id_plant` != '0' AND `time` > '$time'"),0);
$sc=$cg*$soil['cena'];
{
$rat=worker_experience((string)$soil['rating'], get_defined_vars(), 'soiler_act', true);
$st=$soil['time'];
$st_hp_act=0;
$st_mc_hp_act=0;
$st_soiler_act=0;
if(isset($hp_act))$st_hp_act=($st/100)*$hp_ps;
if(isset($mc_hp_act))$st_mc_hp_act=($st/100)*$mc_hp_ps;
if(isset($soiler_act))$st_soiler_act=($st/100)*$soiler_act;
$st=$st_hp_act+$st_soiler_act+$st+$st_mc_hp_act;
$uid=(int)$ku['id'];
db_tx(function () use ($uid, $soil, $time, $st, $rat) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
$grounds=db_all('SELECT `id` FROM `kolhoz_ground` WHERE `id_user` = ? AND `soil` = \'0\' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ? FOR UPDATE', [$uid, $time, $time]);
if (!$grounds) return false;
$cost=count($grounds)*(int)$soil['cena'];
if ($cost > 0 && !wallet_spend($uid, 'money', $cost)) return false;
$vc=0;
foreach($grounds as $post) {
$changed=db_exec('UPDATE `kolhoz_ground` SET `time` = `time` - ?, `soil` = \'1\' WHERE `id` = ? AND `id_user` = ? AND `soil` = \'0\' AND `time_soil` <= ? AND `id_plant` != 0 AND `time` > ?', [$st, (int)$post['id'], $uid, $time, $time]);
if($changed !== 1) throw new RuntimeException('Не удалось удобрить грядку');
$vc++;
}
if(db_exec('UPDATE `kolhoz_user` SET `agronom` = CAST(`agronom` AS SIGNED) + ? WHERE `id` = ?', [$vc, $uid]) < 0) throw new RuntimeException('Не удалось записать удобрение');
$orat=experience_multiply($rat,$vc);
if($orat != 0) wallet_adjust($uid, 'rating', $orat);
update_mc($orat);
return true;
});
}
}
/////////собрать//////////
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `time` <= '$time' AND `id_plant` != '0'"),0)!=0)
{
$gos=$gos ?? []; $mc=$mc ?? null;
$uid=(int)$ku['id'];
$effects=get_defined_vars();
db_tx(function () use ($uid,$time,$effects,$gos,$mc) {
$user=db_row('SELECT `gardener`, `garden_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
if (!$user || (int)$user['gardener']!==3 || (int)$user['garden_time']<=$time) return false;
[$worked,$total]=manual_farm_harvest($uid, null, $time, $effects, $gos, $mc, false, false);
if (!$worked) return false;
$n=db_exec("INSERT INTO `kolhoz_journal` SET `works` = 'собрал урожай в амбар', `id_user` = ?, `garden` = 'Ярило', `time` = ?", [$uid,$time]);
if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось записать работу садовника');
return true;
});
}
}
?>