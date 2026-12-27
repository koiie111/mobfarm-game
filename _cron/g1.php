<?php 
include_once dirname(__FILE__).'/guard.php';
require_once __DIR__ . '/../inc/lib/worker_experience.php';
$time=time();
require_once __DIR__ . '/../inc/bootstrap.php';
bootstrap_cli();
$x=db_query("SELECT * FROM `kolhoz_user` WHERE `gardener` = '1' AND `garden_time` > '$time' ");
while($ku=db_fetch_array($x))
{
include __DIR__ . '/tehnika.php';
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
}
?>