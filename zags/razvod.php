<?php
csrf_check();


$set['title']='Развод';

if(!empty($ku)){
echo "<div class='event'><h1>РАЗВОД:(</h1><div class='content block'>";



if(!$ku['brak']){echo 'Вы не состоите в браке!';}else{
$spouseId = db_val('SELECT id FROM kolhoz_user WHERE nick = ?', [$ku['brak']]);
db_exec("UPDATE kolhoz_user SET brak = '' WHERE id = ? OR id = ?", [$ku['id'], $spouseId]);

echo'Ну что '.hsc($ku['nick']).' тебе надоело жить с '.hsc($ku['brak']).'.
<br/>В вашей семье постоянно раздоры и '.hsc($ku['brak']).' больше не любит тебя!
Объявляю ваш брак не дествительным<br/>
Ну вот вы и свободный человек!<br/>
Не думал заного сыграть свадьбу?<br/>
Ну дык какова черта медлить<br/> Пора уже сделать новое <br/>
<a href="?zags">Предложение</a>';


if ($spouseId !== null) {
    $msg_game = 'Вы были разведены! Ваша половинка вас больше не любит:(';
    db_exec("INSERT INTO kolhoz_mail (id_user, id_kont, msg, time, type) VALUES (?, ?, ?, ?, 'to')",
        [$ku['id'], $spouseId, $msg_game, time()]);
}
}

echo '<div class="msg"><a href="/">На главную</a></div>';
}else{
echo '<div class="msg">Развод закрыт администрацией</div>';
};


include_once 'inc/foot.php';
?>
