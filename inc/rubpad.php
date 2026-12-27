<?php 
require_once 'inc/lib/rubpad_economy.php';
require_once 'inc/lib/action_token.php';
if (!isset($ku) || empty($ku['id'])) { http_response_code(403); return; }
if(isset($_GET['take']))csrf_check();
echo "<div class='event'><h1>Рубинопад</h1></div>";
echo "<div class='block'>";
echo "<center><img src='images/podarok.png' alt='Подарок'></center>";
$now=time();
$uid = (int)$ku['id'];
$state = rubpad_state($uid, $now, isset($_GET['take']),
    static fn(): bool => action_token_consume_tx($uid, 'rubpad', $_POST['once'] ?? $_GET['once'] ?? null));
if ($state === false) return;
$gift=$state['gift']; $time=(int)$gift['last_auth']+84600;
echo "<div class='post'>";
if(isset($_GET['take'])) {
    if ($state['won'] !== null) {
        $prizes=[1=>10,2=>20,3=>30,4=>40,5=>50,6=>60,7=>10000];
        echo "Поздравляем, вы получили <b>".number_format($prizes[$state['won']])."</b> <img width='16' height='16' src='images/icons/ruby.png' alt='o'><br>";
    } else echo "Вы уже получали сегодня подарок<br><br>";
}
if ($time < $now) {
echo "
<img src='images/rubpad.png' alt='o'>
Забирайте подарки по порядку. За первые шесть вы получите от 10 до 60 рубинов, а за седьмой — <b>10 000</b> <img width='16' height='16' src='images/icons/ruby.png' alt='рубинов'>. Затем серия начнётся заново.
<form action='?rubpad&take' method='post'>".csrf_field()."<input type='hidden' name='once' value='".action_token_issue($uid, 'rubpad')."'><br/>
<input type='submit' class='button' name='take' value='Получить подарок'/>
</form>";
} else {
$hour_t = ceil(($time - $now) / 3600);
if ($hour_t == 1 or $hour_t == 21) {
$hour = 'час';
} elseif ($hour_t >= 2 and $hour_t <= 4 or $hour_t >= 22 and $hour_t <= 24) {
$hour = 'часа';
} else {
$hour = 'часов';
}
echo "Вы уже получали сегодня подарок.<br>Приходите через <b>$hour_t $hour</b> ";
}
echo "</div>";
include_once 'inc/foot.php';
?>