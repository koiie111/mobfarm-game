<?php
require_once 'inc/lib/tree_income.php';
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
if(isset($_GET['mytreefarm'], $_GET['money_all']))
{
csrf_check();
$conveyorBonus=$conveyor_act2 ?? 0;
$multiplier=1+$conveyorBonus/100;
$uid=(int)$ku['id']; $once=$_GET['once'] ?? null;
collect_tree_income($uid, null, $time, $multiplier, $mc ?? null,
    static function () use ($uid,$once): bool {
        if (!action_token_consume_tx($uid,'tree_income_all',$once)) return false;
        if ((int)db_val('SELECT `conveyor2` FROM `kolhoz_user` WHERE `id` = ?', [$uid])<=0) return false;
        return true;
    });
if (http_response_code() === 409) return;
header("Location:?mytreefarm&".passgen());
exit;
}
