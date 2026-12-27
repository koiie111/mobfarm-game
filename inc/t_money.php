<?php
require_once 'inc/lib/tree_income.php';
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
if(isset($_GET['mytreefarm'], $_GET['money']))
{
csrf_check();
$conveyorBonus=isset($conveyor_act2) ? (1/100)*$conveyor_act2 : 0;
$multiplier=$conveyorBonus+1;
$uid=(int)$ku['id']; $once=$_GET['once'] ?? null;
collect_tree_income($uid, (int)$_GET['money'], $time, $multiplier, $mc ?? null,
    static function () use ($uid,$once): bool {
        if (!action_token_consume_tx($uid,'tree_income_single',$once)) return false;
        return true;
    });
if (http_response_code() === 409) return;
header("Location:?mytreefarm&".passgen());
exit;
}
?>