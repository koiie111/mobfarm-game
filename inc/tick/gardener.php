<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/worker_field.php';
require_once __DIR__ . '/../lib/worker_experience.php';

/**
 * @param array<array-key,mixed> $ku
 * @param array<string,mixed> $effects
 * @param array<array-key,mixed> $gos
 * @param array<array-key,mixed>|null $mc
 * @param array<array-key,mixed>|null $mcu
 * @return array{notices:array<string,mixed>,messages:list<string>}
 */
function tick_gardener(array &$ku, int $time, array $effects, array $gos, ?array &$mc, ?array &$mcu): array
{
    $notices = []; $messages = [];
    $rat_school_act = $rat_lib_act = 0;
    $hp_act = $effects['hp_act'] ?? null;
    $hp_ps = $effects['hp_ps'] ?? null;
    $mc_hp_act = $effects['mc_hp_act'] ?? null;
    $mc_hp_ps = $effects['mc_hp_ps'] ?? null;
    $sc_act = $effects['sc_act'] ?? null;
    $vtr_act = $effects['vtr_act'] ?? null;
    $irregate_act = $effects['irregate_act'] ?? null;
    $irregate_act_mnp = $effects['irregate_act_mnp'] ?? null;
    $irregate_act_m = $effects['irregate_act_m'] ?? null;
    $drakon_act = $effects['drakon_act'] ?? null;
    $school_act = $effects['school_act'] ?? null;
    $lib_act = $effects['lib_act'] ?? null;
    $shmel_act = $effects['shmel_act'] ?? null;
    $dexp = $effects['dexp'] ?? null;
    $cultivator_act = $effects['cultivator_act'] ?? null;
    $seeder_act = $effects['seeder_act'] ?? null;
    $seeder_act_skid = $effects['seeder_act_skid'] ?? null;
    $soiler_act = $effects['soiler_act'] ?? null;
    $harvester_act = $effects['harvester_act'] ?? null;
    $catchfish_act = $effects['catchfish_act'] ?? null;
    $yastreb_act = $effects['yastreb_act'] ?? null;
    $greenhouse_act = $effects['greenhouse_act'] ?? null;
    $greenhouse_ps = $effects['greenhouse_ps'] ?? null;
    $credit = static function ($rating) use (&$ku, &$mc, &$mcu, $time): void {
        collective_rating_credit_context($rating, (int)$ku['id'], $mc, $mcu, $time);
    };
if($ku['garden_time']<=$time){
if ((int)$ku['gardener'] !== 0 || (int)$ku['garden_time'] !== 0) {
    db_exec("UPDATE `kolhoz_user` SET `gardener` = '0', `garden_time` = '0' WHERE `id` = ? AND (`garden_time` = '' OR CAST(`garden_time` AS DECIMAL(65,0)) <= ?) AND (`gardener` <> '0' OR `garden_time` <> '0')", [(int)$ku['id'], $time]);
}}else{
if($ku['gardener']==1)$gd_water=1;$name='Молчан';
if($ku['gardener']==2){$gd_water=1;$name='Казимир';$gd_harvest=1;$gd_cultivate=1;$gd_seat=1;}
if($ku['gardener']==3){$gd_water=1;$name='Ярило';
$gd_harvest=1;
$gd_cultivate=1;
$gd_seat=1;
$gd_soil=1;
}
if(isset($gd_water) AND db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` != '0' AND (`time_water` = '$time' OR `time_water` < '$time') AND `time` > '$time' AND (`soil` = '0' AND `time_soil` > '$time' OR `soil` = '1')"),0)!=0){

if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` != '0' AND  `time_water` < '".time()."' AND `time` > '".time()."' AND (`soil` = '0' AND `time_soil` > '".time()."' OR `soil` = '1')LIMIT 1"),0)!=0)
{
$nt=1800;
$rat=worker_experience((string)5, $effects, 'irregate_act', true);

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


[$worked,$orat]=worker_field_water((int)$ku['id'], 'kolhoz_ground', 'gardener', (int)$ku['gardener'], $rat, $nt, $ntt, $time, $credit);
if ($worked) {
$notices['rating']=$orat;
$ku['rating']=db_val("SELECT `rating` FROM `kolhoz_user` WHERE `id` = ?", [(int)$ku['id']]);
}
}

$messages[]="<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>
<img width=\"16\" height=\"16\" src=\"images/icons/gardener".$ku['gardener'].".png\" alt=\"\"> Садовник ".$name." полил грядки
</span></li></ul></div>";}



if(isset($gd_cultivate) AND db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator` = '0'"),0)!=0)
{
$rat=worker_experience((string)5, $effects, 'cultivator_act', false);
[$worked,$orat]=worker_field_cultivate((int)$ku['id'], 'kolhoz_ground', 'gardener', (int)$ku['gardener'], $rat, $time, $credit);
if ($worked) {
$notices['rating']=$orat;
$ku['rating']=db_val("SELECT `rating` FROM `kolhoz_user` WHERE `id` = ?", [(int)$ku['id']]);
}

$messages[]="<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>
<img width=\"16\" height=\"16\" src=\"images/icons/gardener".$ku['gardener'].".png\" alt=\"\"> Садовник ".$name." вскопал грядки
</span></li></ul></div>";}





if(isset($gd_harvest) AND db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND (`time` < '$time' OR `time` = '$time') AND `id_plant` != '0'"),0)!=0)
{
[$worked,$ohv]=worker_field_harvest((int)$ku['id'], 'kolhoz_ground', 'gardener', (int)$ku['gardener'], $time, get_defined_vars(), $gos, $mc);
if ($worked) {
$notices['harvest']=$ohv;
$ku['rating']=db_val("SELECT `rating` FROM `kolhoz_user` WHERE `id` = ?", [(int)$ku['id']]);
}

$messages[]="<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>
<img width=\"16\" height=\"16\" src=\"images/icons/gardener".$ku['gardener'].".png\" alt=\"\"> Садовник ".$name." собрал урожай
</span></li></ul></div>";}








if(isset($gd_seat) AND db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `id_plant` = '0' AND `cultivator` = '1'"),0)!=0)
{
if(farm_can_plant((int)$ku['last_plant']))
{
$plant=db_fetch_array(db_querll("SELECT * FROM `kolhoz_plant` WHERE `id` = '$ku[last_plant]'"));
if ($plant) {
$mon=($plant['cena']/100)*$seeder_act_skid;
$money=floor($plant['cena']-$mon);
$rat=worker_experience((string)$plant['rating'], $effects, 'seeder_act', false);

if($gos['id_plant']==$plant['id'] && $gos['type']=='rating' && isset($mc))$rat=experience_multiply($rat,2);
[$worked,$sc,$orat]=worker_field_seat((int)$ku['id'], 'kolhoz_ground', 'gardener', (int)$ku['gardener'], $plant, (int)$money, $rat, $time, $credit);
if ($worked) $notices['rating']=$orat;
else { wallet_refresh($ku); $notices['no_money']=max(0, $sc-$ku['money']); }

$messages[]="<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>
<img width=\"16\" height=\"16\" src=\"images/icons/gardener".$ku['gardener'].".png\" alt=\"\"> Садовник ".$name." посадил указанное вами растение
</span></li></ul></div>";}}}




if(isset($gd_soil) AND db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = '$ku[id]' AND `soil` = '0' AND (`time_soil` = '$time' OR `time_soil` < '$time') AND `id_plant` != '0' AND `time` > '$time'"),0)!=0)
{
if($ku['last_soil']!=0)
{
$soil=db_fetch_array(db_querll("SELECT * FROM `kolhoz_soil` WHERE `id` = '$ku[last_soil]'"));
$rat=worker_experience((string)$soil['rating'], $effects, 'soiler_act', true);

$st=$soil['time'];
$st_hp_act=0;
$st_mc_hp_act=0;
$st_soiler_act=0;
if(isset($hp_act))$st_hp_act=($st/100)*$hp_ps;
if(isset($mc_hp_act))$st_mc_hp_act=($st/100)*$mc_hp_ps;
if($soiler_act)$st_soiler_act=($st/100)*$soiler_act;
$st=$st_hp_act+$st_soiler_act+$st+$st_mc_hp_act;

[$worked,$sc,$orat]=worker_field_soil((int)$ku['id'], 'kolhoz_ground', 'gardener', (int)$ku['gardener'], $soil, $st, $rat, $time, true, $credit);
if ($worked) $notices['rating']=$orat;
else { wallet_refresh($ku); $notices['no_money']=max(0, $sc-$ku['money']); }
}
$messages[]="<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>
<img width=\"16\" height=\"16\" src=\"images/icons/gardener".$ku['gardener'].".png\" alt=\"\"> Садовник ".$name." удобрил указанным вами удобрением
</span></li></ul></div>";}



}

    return ["notices" => $notices, "messages" => $messages];
}
