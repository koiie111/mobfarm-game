<?php
require_once 'inc/lib/action_token.php';
echo"<div class='block'>";
$user=$ku;
if(!isset($ku)){
header("Location:/aut.php");
exit;
}
$action=htmlspecialchars(trim((string)($_GET['action'] ?? '')));
if(ctype_digit($action))csrf_check();
switch ($action){
default:
echo "Хмм...";
break;
######
case '1':
case '2':
case '3':
case '4':
case '5':
case '6':
case '7':
case '8':
case '9':
$exchanges = [
    '1' => ['zver_a', 50, 100000], '2' => ['zver_b', 40, 40000],
    '3' => ['zver_c', 10, 80000], '4' => ['zver_d', 6, 50000],
    '5' => ['zver_e', 3, 10000], '6' => ['zver_f', 3, 20000],
    '7' => ['zver_h', 3, 25000], '8' => ['zver_i', 3, 33000],
    '9' => ['zver_j', 3, 27000],
];
[$column, $count, $reward] = $exchanges[$action];
$uid = (int)$user['id'];
require_once 'inc/lib/experience.php';
$ohota_rating = experience_universal(experience_multiply((string)$ku['level'], $reward), get_defined_vars(), isset($dexp));
$exchanged = db_tx(function () use ($uid, $column, $count, $ohota_rating) {
    if (db_val('SELECT id FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]) === null) return false;
    if (!action_token_consume_tx($uid, 'hunt_exchange', $_POST['once'] ?? null)) return false;
    if (db_exec("UPDATE `oxota` SET `$column` = `$column` - ? WHERE `ids` = ? AND `$column` >= ?", [$count, $uid, $count]) !== 1) return false;
    wallet_adjust($uid, 'rating', $ohota_rating);
    return true;
});
if (http_response_code() === 409) return;
if (!$exchanged) {
    header("Location: ?action=error&");
    exit;
}
$_SESSION['rating'] = $ohota_rating;
echo "<div class='msg'>Успешно!</div>";
break;
case'error':
echo "<div class='err'>У вас не хватает зверей!</div>";
break;
}
#####
echo "<div class='block'><a href='?ohota_xran'>Назад</a></div>";
#####
include_once 'inc/foot.php';
?>