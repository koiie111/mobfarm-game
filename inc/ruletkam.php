<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/minigame_economy.php';
require_once 'inc/lib/action_token.php';
$mazePurchase=isset($_GET['pulym']); $mazePlay=isset($_GET['go']);
if ($mazePurchase || $mazePlay) csrf_check();
if ($mazePurchase && $mazePlay) { http_response_code(400); return; }
$uid=(int)$ku['id'];
$mazeToken=$_GET['once'] ?? null;
$mazePageToken=null;
$mazeGameLink=static function (string $action) use ($uid, &$mazePageToken): string {
    $mazePageToken ??= action_token_issue($uid, 'maze_game');
    return '?ruletkam&'.$action.csrf_q().'&once='.$mazePageToken;
};
if($mazePurchase)
{
$bought=db_tx(function () use ($uid, $mazeToken) {
    if (!action_token_consume_tx($uid, 'maze_game', $mazeToken)) return false;
    if (!wallet_spend($uid, 'rubies', 1)) return false;
    minigame_ammo_adjust($uid, 'pulym', 1);
    return true;
});
if (http_response_code() === 409) exit;
if ($bought) {
    $ku['pulym']=db_val('SELECT `pulym` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    echo "<div class='block'>Вы купили 1 ход за 1 рубин.<br><a href='".$mazeGameLink('go')."'>Зайти в лабиринт</a></div>";
} else {
    wallet_refresh($ku);
    echo "<div class='block'>Не хватает рубинов.</div>";
}
} elseif ($mazePlay) {
$result=db_tx(function () use ($uid, $mazeToken) {
    $row=db_row('SELECT `rubies`, `pulym` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if ($row === null) return 'no_moves';
    if (!action_token_consume_tx($uid, 'maze_game', $mazeToken)) return false;
    if ((int)$row['pulym'] <= 0) return 'no_moves';
    if (!minigame_has_ruby((string)$row['rubies'])) return 'no_rubies';
    $go=random_int(1,4);
    $reward=0;
    $rubyDelta=0;
    $moveDelta=-1;
    if ($go === 1) { $reward=random_int(0,5); $rubyDelta=$reward; }
    elseif ($go === 2) { $rubyDelta=-1; }
    elseif ($go === 3) { $reward=random_int(0,1); $moveDelta=$reward; }
    minigame_apply($uid, 'pulym', $rubyDelta, $moveDelta);
    return [$go, $reward];
});
if (http_response_code() === 409) exit;
if ($result === 'no_moves') {
    echo "<div class='block'>Ходы закончились. <a href='".$mazeGameLink('pulym')."'>Купить ход</a></div>";
} elseif ($result === 'no_rubies') {
    echo "<div class='block'>Для хода нужен хотя бы один рубин.</div>";
} else {
    [$go, $reward]=$result;
    $ku['pulym']=db_val('SELECT `pulym` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
    wallet_sync_snapshot($uid, 'rubies');
    echo "<div class='event'><h1>Овощной лабиринт</h1></div>";
    if ($go === 1) {
        if ($reward === 0) echo "<div class='block'>Вы попали в тупик, но сохранили рубины.</div>";
        else echo "<div class='block'>Верный путь! Найдено рубинов — ".(int)$reward.".</div>";
    } elseif ($go === 2) {
        echo "<div class='block'>Неверный путь. Вы потеряли 1 рубин.</div>";
    } elseif ($go === 3) {
        echo "<div class='block'>".($reward ? 'Вы получили дополнительный ход.' : 'Вы сохранили ход.')."</div>";
    } else {
        echo "<div class='block'>Вы зашли в тупик.</div>";
    }
    echo "<div class='event'><h3>Выберите направление</h3></div>
    <div class='block'><center><a href='".$mazeGameLink('go')."'>↑ Вверх</a><br>
    <a href='".$mazeGameLink('go&reflesh')."'>← Влево</a> | <a href='".$mazeGameLink('go&reflesh&1')."'>Вправо →</a><br>
    <a href='".$mazeGameLink('go&reflesh&3')."'>↓ Вниз</a></center></div>
    <div class='block'><a href='".$mazeGameLink('pulym')."'>Купить ход</a></div>";
}
} else {
    echo "<div class='block'><a href='".$mazeGameLink('go')."'>Войти в лабиринт</a><br><a href='".$mazeGameLink('pulym')."'>Купить ход</a></div>";
}
include_once 'inc/foot.php';
?>
