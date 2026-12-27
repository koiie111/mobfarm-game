<?php
require_once 'inc/lib/action_token.php';

if (!isset($ku) || empty($ku['id'])) { http_response_code(403); return; }
csrf_check();
$uid = (int)$ku['id'];
$message = '';
$shot = db_tx(static function () use ($uid, &$message) {
    if (db_val('SELECT id FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]) === null) return false;
    if (!action_token_consume_tx($uid, 'hunt_shot', $_GET['once'] ?? null)) return false;
    $hunter = db_row('SELECT lok, patron, time FROM oxota WHERE ids = ? FOR UPDATE', [$uid]);
    if (!$hunter || !in_array((int)$hunter['lok'], [1, 2, 3], true)) return false;
    $now = time();
    if ((int)$hunter['time'] >= $now - 15) { $message = 'cooldown'; return false; }
    if ((int)$hunter['patron'] <= 0) { $message = 'empty'; return false; }
    $number = random_int(1, 9);
    $columns = [1=>'zver_a', 'zver_b', 'zver_c', 'zver_d', 'zver_e', 'zver_f', 'zver_h', 'zver_i', 'zver_j'];
    $column = $columns[$number];
    if (db_exec("UPDATE oxota SET time = ?, patron = patron - 1, zvereu_ubito = zvereu_ubito + 1,
        `$column` = `$column` + 1 WHERE ids = ? AND patron > 0", [$now, $uid]) !== 1) return false;
    return [(int)$hunter['lok'], $number];
});
if (http_response_code() === 409) return;

echo "<div class='block'>";
if (is_array($shot)) {
    [$location, $number] = $shot;
    $names = [1=>'kaktuz', 'Кот', 'Обезьяна', 'Бегемот', '------', 'Морт', 'Морт', 'Морт', 'Морт'];
    echo '<center><table width="162" height="162" style="color: white; background-image: url(zver/kroog.png);" border="0">';
    echo "<td valign='bottom'><img src='zver/{$location}r/$number.png' alt='$names[$number]'/><br /><br /></td></table></center>";
    echo '<center><form action="?ohota_index" method="POST">'.csrf_field().'<input type="submit" name="" value="Стрелять" /></form></center>';
} elseif ($message === 'empty') {
    echo 'У вас закончились патроны!';
} elseif ($message === 'cooldown') {
    echo '<div class="err">Стрелять можно раз в 15 секунд. <a href="?ohota_ok'.csrf_q().'&once='.action_token_issue($uid, 'hunt_shot').'">Обновить</a></div>';
}
echo "<div class='event'><a href='?ohota_index&id=$uid'>Назад</a></div></div>";
include_once 'inc/foot.php';
