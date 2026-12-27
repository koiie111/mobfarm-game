<?php
require_once 'inc/lib/action_token.php';
if (!isset($ku) || empty($ku['id'])) { http_response_code(403); return; }
if (!isset($_GET['take']) && !isset($_GET['once']) && !isset($_POST['once'])) {
    if (($_GET['podarok'] ?? '') !== 'view') csrf_check();
    $once = action_token_issue((int)$ku['id'], 'daily_gift');
    echo '<form action="?podarok&amp;take" method="post">'.csrf_field()
        .'<input type="hidden" name="once" value="'.$once.'"><button type="submit">Получить ежедневный подарок</button></form>';
    return;
}
csrf_check();
$gift = db_tx(function () use ($ku, $time) {
    $uid = (int)$ku['id'];
    $user = db_row('SELECT * FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if (!$user) return false;
    if (!action_token_consume_tx($uid, 'daily_gift', $_POST['once'] ?? $_GET['once'] ?? null)) return false;
    if ($user['podarok'] > $time) return false;

    // Для дня 15 награда в исходных правилах не задана.
    $day = (int)$user['pod'];
    $pod = ($day < 0 || $day === 15) ? null : ($day > 15 ? 1500 : ($day + 1) * 100);
    $pod2 = (int)$user['level'] * 100000;
    if ($pod2 > 0) wallet_add($uid, 'money', $pod2);
    if ($pod !== null) wallet_add($uid, 'rubies', $pod);
    $hydroTime = $user['hydropinics_time'] > $time ? $user['hydropinics_time'] + 3600 : $time + 3600;
    $hydroType = $user['hydropinics_type'] > 0 ? $user['hydropinics_type'] + 50 : 50;
    $nextDay = $user['timepodarok'] <= $time ? 0 : $day + 1;
    if (db_exec('UPDATE `kolhoz_user` SET `hydropinics_time` = ?, `hydropinics_type` = ?, `botanik` = ?, `pod` = ?, `podarok` = ?, `timepodarok` = ? WHERE `id` = ?',
        [$hydroTime, $hydroType, $user['botanik'] + 3600, $nextDay, $time + 86400, $time + 172800, $uid]) < 0) {
        throw new \RuntimeException('Не удалось сохранить ежедневный подарок');
    }
    return [$pod, $pod2];
});
if (is_array($gift)) {
    [$pod, $pod2] = $gift;
    wallet_refresh($ku);
    echo "<div class='feedback'><font color='white'>Спасибо, что Вы играете в нашу игру. <br>Вам подарок: <img src='images/icons/money.png' /> <span class='title'>$pod2</span> и <img src='images/icons/ruby.png' /> <span class='title'>$pod</span><br>Монеты в подарок выдаются каждый день.<br>Активирован <img width='16' height='16' src='images/icons/hydropinics.png' /> <span class='epic'>Гидропоника</span></div>";
}
?>
