<?php
require_once 'inc/lib/pet_income.php';
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
if(isset($_GET['mypetfarm'], $_GET['money_all']))
{
csrf_check();
$conveyorBonus=isset($conveyor_act) ? (1/100)*$conveyor_act : 0;
$vetBonus=isset($vet_act) ? (1/100)*$vet_ps_m : 0;
$multiplier=$conveyorBonus+$vetBonus+1;
$uid=(int)$ku['id']; $once=$_GET['once'] ?? null;
collect_pet_income($uid, null, $time, $multiplier, $mc ?? null,
    static function () use ($uid,$once): bool {
        if (!action_token_consume_tx($uid,'pet_income_all',$once)) return false;
        if ((int)db_val('SELECT `conveyor` FROM `kolhoz_user` WHERE `id` = ?', [$uid])<=0) return false;
        return true;
    });
if (http_response_code() === 409) return;
header("Location:?mypetfarm&".passgen());
exit;
}
?>
