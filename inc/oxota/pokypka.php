<?php
require_once 'inc/lib/action_token.php';
echo"<div class='block'>";


if(!isset($ku)){
header("Location:/");
exit;
}
$user=$ku;
$action=htmlspecialchars(trim((string)($_GET['action'] ?? '')));




if(ctype_digit($action))csrf_check();
switch ($action){
default:
$once = action_token_issue((int)$ku['id'], 'hunt_ammo');
echo "1) <a href='?ohota_pokypka&action=1".csrf_q()."&once=$once'>50 рубинов - 10 патронов</a><br />\n";
echo "2) <a href='?ohota_pokypka&action=2".csrf_q()."&once=$once'>99 рубинов - 20 патронов</a><br />\n";
echo "3) <a href='?ohota_pokypka&action=3".csrf_q()."&once=$once'>150 рубинов - 30 патронов</a><br />\n";
echo "4) <a href='?ohota_pokypka&action=4".csrf_q()."&once=$once'>198 рубинов - 40 патронов</a><br />\n";
echo "5) <a href='?ohota_pokypka&action=5".csrf_q()."&once=$once'>250 рубинов - 50 патронов</a><br />\n";
echo "6) <a href='?ohota_pokypka&action=6".csrf_q()."&once=$once'>300 рубинов - 60 патронов</a><br />\n";
echo "7) <a href='?ohota_pokypka&action=7".csrf_q()."&once=$once'>350 рубинов - 70 патронов</a><br />\n";
echo "8) <a href='?ohota_pokypka&action=8".csrf_q()."&once=$once'>400 рубинов - 80 патронов</a><br />\n";
echo "9) <a href='?ohota_pokypka&action=9".csrf_q()."&once=$once'>450 рубинов - 90 патронов</a><br />\n";
echo "10) <a href='?ohota_pokypka&action=10".csrf_q()."&once=$once'>499 рубинов - 100 патронов</a><br />\n";
echo "11) <a href='?ohota_pokypka&action=11".csrf_q()."&once=$once'>500000 монет - 20 патронов</a><br />\n";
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
case '10':
case '11':
$packages = [
    '1' => ['rubies', 50, 10], '2' => ['rubies', 99, 20],
    '3' => ['rubies', 150, 30], '4' => ['rubies', 198, 40],
    '5' => ['rubies', 250, 50], '6' => ['rubies', 300, 60],
    '7' => ['rubies', 350, 70], '8' => ['rubies', 400, 80],
    '9' => ['rubies', 450, 90], '10' => ['rubies', 499, 100],
    '11' => ['money', 500000, 20],
];
[$currency, $price, $ammo] = $packages[$action];
$uid = (int)$user['id'];
$bought = db_tx(function () use ($uid, $currency, $price, $ammo) {
    if (db_val('SELECT id FROM kolhoz_user WHERE id = ? FOR UPDATE', [$uid]) === null) return false;
    if (!action_token_consume_tx($uid, 'hunt_ammo', $_GET['once'] ?? null)) return false;
    if (!wallet_spend($uid, $currency, $price)) return false;
    return db_exec('UPDATE `oxota` SET `patron` = `patron` + ? WHERE `ids` = ?', [$ammo, $uid]) === 1;
});
if (http_response_code() === 409) return;
if (!$bought) {
    wallet_refresh($ku);
    header("Location: ?ohota_pokypka&action=error&");
    exit;
}
echo "<div class='event'>Успешно!</div>";
break;
case'error':
echo "<div class='event'>У вас не хватает рубинов!</div>";
break;
}


#####
echo "<div class='block'><a href='?ohota_index&id=$user[id]'>Назад</a></div></div>";
#####
include_once 'inc/foot.php';
?>