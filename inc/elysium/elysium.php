<?php 
$doc_root = dirname(__DIR__, 2);

if($ku['elysium_open']!=1){
if(isset($_GET['activation'])){
csrf_check();
if($ku['level']>=30){
$uid=(int)$ku['id'];
$opened=db_tx(function () use ($uid) {
if (!wallet_spend($uid, 'euro', 5000)) return false;
return db_exec('UPDATE `kolhoz_user` SET `elysium_open` = 1 WHERE `id` = ? AND `level` >= 30 AND `elysium_open` != 1', [$uid]) === 1;
});
if($opened){header('location:?elysium'); exit;}
wallet_refresh($ku);
err_game('У вас не хватает ресурсов!');
} else {err_game('Ваш уровень меньше 30-го.');}
}

echo '<div class="event"><h1>Элизиум</h1></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";

echo 'Здравствуйте! Открыть элизиум стоит 50 рублей!</br>';
echo '<br><span style="padding-bottom:3px; display:block;"></span><li><a href="?mail&new_msg=1" class="button_one">Купить</a>'."\n";

echo '</div></div>'."\n";
include_once($doc_root.'/inc/foot.php');
} else {

if(isset($_GET['color_nick'])){
http_response_code(404);
echo '<div class="content">Раздел недоступен.</div>';
exit;
}
elseif(isset($_GET['location_one'])){include_once($doc_root.'/inc/elysium/location_one.php');}
elseif(isset($_GET['location_two'])){include_once($doc_root.'/inc/elysium/location_two.php');}

echo '<div class="event"><h1>Элизиум</h1></div>'."\n";
echo '<div class="content"><div class="content block">'."\n";
echo '<li class="title">Добро пожаловать на элизиум, рай богачей!</li><span style="padding-bottom:6px; display:block;"></span>'."\n";
echo '<li> <a href="?elysium&location_one" class="button_one">Планета Монет</a></li><span style="padding-bottom:3px; display:block;"></span>'."\n";
echo '<li> <a href="?elysium&location_two" class="button_one">Планета Рубинов</a></li><span style="padding-bottom:3px; display:block;"></span>'."\n";
echo '</div></div>'."\n";
include_once($doc_root.'/inc/foot.php');
}
?>
