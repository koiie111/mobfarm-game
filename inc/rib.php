<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/minigame_economy.php';
require_once 'inc/lib/action_token.php';
$shootingPurchase=isset($_GET['cherv']); $shootingPlay=isset($_GET['go']);
if ($shootingPurchase || $shootingPlay) csrf_check();
if ($shootingPurchase && $shootingPlay) { http_response_code(400); return; }
$uid=(int)$ku['id'];
$shootingToken=$_GET['once'] ?? null;
$shootingPageToken=null;
$shootingGameLink=static function (string $action) use ($uid, &$shootingPageToken): string {
    $shootingPageToken ??= action_token_issue($uid, 'shooting_game');
    return '?rib&'.$action.csrf_q().'&once='.$shootingPageToken;
};
if($shootingPurchase)
{
$bought=db_tx(function () use ($uid, $shootingToken) {
    if (!action_token_consume_tx($uid, 'shooting_game', $shootingToken)) return false;
    if (!wallet_spend($uid, 'rubies', 15)) return false;
    minigame_ammo_adjust($uid, 'cherv', 15);
    return true;
});
if (http_response_code() === 409) exit;
if($bought) {
    $ku['cherv']=db_val('SELECT `cherv` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    echo "<img width='100%' src='images/rib.jpg' alt='o'>";
    echo "<div class='block'>Вы купили 15 патронов за 15 рубинов.<br><a href='".$shootingGameLink('go')."'>Играть.</a></div>";
} else {
    wallet_refresh($ku);
    echo "<div class='block'>Не хватает рубинов.</div>";
}
} elseif ($shootingPlay) {
$result=db_tx(function () use ($uid, $shootingToken) {
    $row=db_row('SELECT `rubies`, `cherv` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if ($row === null) return 'no_ammo';
    if (!action_token_consume_tx($uid, 'shooting_game', $shootingToken)) return false;
    if ((int)$row['cherv'] <= 0) return 'no_ammo';
    if (!minigame_has_ruby((string)$row['rubies'])) return 'no_rubies';
    $go=random_int(1,4);
    $reward=0;
    $rubyDelta=0;
    $ammoDelta=-1;
    if ($go === 1) { $reward=random_int(0,5); $rubyDelta=$reward; }
    elseif ($go === 2) { $rubyDelta=-1; }
    elseif ($go === 3) { $reward=random_int(0,1); $ammoDelta=$reward; }
    minigame_apply($uid, 'cherv', $rubyDelta, $ammoDelta);
    return [$go, $reward];
});
if (http_response_code() === 409) exit;
if ($result === 'no_ammo') {
    echo "<div class='block'>Патроны закончились. <a href='".$shootingGameLink('cherv')."'>Купить патроны</a></div>";
} elseif ($result === 'no_rubies') {
    echo "<div class='block'>Для выстрела нужен хотя бы один рубин.</div>";
} else {
    [$go, $reward]=$result;
    $ku['cherv']=db_val('SELECT `cherv` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    wallet_sync_snapshot($uid, 'rubies');
    echo "<div class='event'><h1>Суперохота!</h1></div>";
    if ($go === 1) {
        if ($reward === 0) echo "<div class='block'>На этот раз без добычи.</div>";
        else echo "<div class='block'>Попадание! Ваш выигрыш в рубинах — ".(int)$reward.".</div>";
    } elseif ($go === 2) {
        echo "<div class='block'>Вы попали в человека. Штраф — 1 рубин.</div>";
    } elseif ($go === 3) {
        echo "<div class='block'>".($reward ? 'Вы нашли ещё один патрон.' : 'Вы сохранили патрон.')."</div>";
    } else {
        echo "<div class='block'>Вы потеряли патрон.</div>";
    }
    echo "<div class='block'><a href='".$shootingGameLink('go')."'>Выстрелить ещё раз</a> (−1 патрон)<br><a href='".$shootingGameLink('cherv')."'>Купить 15 патронов</a> (у вас ".(int)$ku['cherv'].")</div>";
}
} else {
    echo "<div class='block'><a href='".$shootingGameLink('go')."'>Выстрелить</a> (−1 патрон)<br><a href='".$shootingGameLink('cherv')."'>Купить 15 патронов</a></div>";
}
include_once 'inc/foot.php';
?>
