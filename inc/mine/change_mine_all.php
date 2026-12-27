<?php 

if(isset($_GET['mymine']) && isset($_GET['change_mine_all']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator2` = '0'"),0)!=0)

{

$rat=1;

$rat_drakon_act=0;

$rat_sc_act=0;

$rat_lib_act=0;

if(isset($sc_act))$rat_sc_act=$rat*2;

$rat_cultivator2_act=(($rat/100)*$cultivator2_act);

if(isset($drakon_act))$rat_drakon_act=((2/100)*300);

if(isset($lib_act))$rat_lib_act=$rat*2;

if(isset($shmel2_act))$rat_cultivator2_act=$rat_cultivator2_act*2;

$ratt=$rat_drakon_act+$rat_sc_act+$rat_cultivator2_act+$rat_school_act+$rat_lib_act;

if($ratt==0)$rat=$rat;

else $rat=$ratt;

if(isset($dexp))$rat=$rat*2;

$orat=0;

$q=db_query("SELECT * FROM `kolhoz_mine` WHERE `id_user` = '$ku[id]' AND `id_plant2` = '0' AND (`time` = '$time' OR `time` < '$time') AND `cultivator2` = '0'");

while($post=db_fetch_array($q))

{

db_query("UPDATE `kolhoz_mine` SET `cultivator2` = '1' WHERE `id` = '$post[id]' LIMIT 1");
$en=0.20;
db_query("UPDATE `kolhoz_user` SET `rating` = '".($ku['rating']+$rat)."' , `energi` = '".($ku['energi']-$en)."' WHERE `id` = '$ku[id]'");

$orat=$rat+$orat;

}

$_SESSION['rating']=$orat;

update_mc($orat);

header("Location:?mymine&".passgen());

exit;

}

?>