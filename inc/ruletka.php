<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/minigame_economy.php';
require_once 'inc/lib/action_token.php';
$vegetablePurchase=isset($_GET['puly']); $vegetablePlay=isset($_GET['go']);
if ($vegetablePurchase || $vegetablePlay) csrf_check();
if ($vegetablePurchase && $vegetablePlay) { http_response_code(400); return; }
echo "<div class='event'><h1>Арена</h1></div>";
$uid=(int)$ku['id'];
$vegetableToken=$_GET['once'] ?? null;
$vegetablePageToken=null;
$vegetableGameLink=static function (string $action) use ($uid, &$vegetablePageToken): string {
    $vegetablePageToken ??= action_token_issue($uid, 'vegetable_game');
    return '?ruletka&'.$action.csrf_q().'&once='.$vegetablePageToken;
};
if($vegetablePurchase)
{
$bought=db_tx(function () use ($uid, $vegetableToken) {
    if (!action_token_consume_tx($uid, 'vegetable_game', $vegetableToken)) return false;
    if (!wallet_spend($uid, 'rubies', 25)) return false;
    minigame_ammo_adjust($uid, 'puly', 100);
    return true;
});
if (http_response_code() === 409) exit;
if ($bought) {
    $ku['puly']=db_val('SELECT `puly` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    echo "<div class='block'>Вы купили 100 растений за <img width='16' height='16' src='images/icons/ruby.png' alt=''> 25 рубинов.<br><a href='".$vegetableGameLink('go')."'>Бросить растение</a></div>";
} else {
    wallet_refresh($ku);
    echo "<div class='block'>Не хватает рубинов.</div>";
}
} elseif ($vegetablePlay) {
$result=db_tx(function () use ($uid, $vegetableToken) {
    $row=db_row('SELECT `rubies`, `puly` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if ($row === null) return 'no_ammo';
    if (!action_token_consume_tx($uid, 'vegetable_game', $vegetableToken)) return false;
    if ((int)$row['puly'] <= 0) return 'no_ammo';
    if (!minigame_has_ruby((string)$row['rubies'])) return 'no_rubies';
    $go=random_int(1,5);
    $reward=0;
    $rubyDelta=0;
    $ammoDelta=-1;
    if ($go === 5) { $reward=random_int(0,5); $rubyDelta=$reward; }
    elseif ($go === 2) { $rubyDelta=-1; }
    elseif ($go === 3) { $reward=random_int(0,1); $ammoDelta=$reward; }
    minigame_apply($uid, 'puly', $rubyDelta, $ammoDelta);
    return [$go, $reward];
});
if (http_response_code() === 409) exit;
if ($result === 'no_ammo') {
    echo "<div class='block'>Растения закончились. <a href='".$vegetableGameLink('puly')."'>Купить 100 растений</a></div>";
} elseif ($result === 'no_rubies') {
    echo "<div class='block'>Для броска нужен хотя бы один рубин.</div>";
} else {
    [$go, $reward]=$result;
    $ku['puly']=db_val('SELECT `puly` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    wallet_sync_snapshot($uid, 'rubies');
    if ($go === 5) {
        if ($reward === 0) echo "<div class='block'>В этот раз без выигрыша. Попробуйте ещё!</div>";
        else echo "<div class='block'>Точно в цель! Ваш выигрыш в рубинах — ".(int)$reward.".</div>";
    } elseif ($go === 2) {
        echo "<div class='block'>Промах! Вы потеряли 1 рубин.</div>";
    } elseif ($go === 3) {
        echo "<div class='block'>".($reward ? 'Вы получили ещё одно растение.' : 'Растение вернулось к вам.')."</div>";
    } else {
        echo "<div class='block'>Овощную пушку заклинило. Растение испорчено.</div>";
    }
    echo "<div class='pt'><a href='".$vegetableGameLink('go')."'>Бросить ещё раз</a> (−1 растение)<br><a href='".$vegetableGameLink('puly')."'>Купить 100 растений</a> (у вас ".(int)$ku['puly'].")<div class='minor'>Максимальный выигрыш — 5 рубинов.</div></div>";
}
} else {
    echo "<div class='block'><a href='".$vegetableGameLink('go')."'>Кинуть</a> (-1 растение)<br><a href='".$vegetableGameLink('puly')."'>Купить 100 растений</a></div>";
}
include_once 'inc/foot.php';
?>
