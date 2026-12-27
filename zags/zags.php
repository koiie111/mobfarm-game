<?php 
if($ku['level']<2)
{
echo'
<div class="event"><h1>Центральный Загс</h1></div>
<div class="content">
<div class="content block">
Загс доступен с 2-го ур.
</div></div>';
include_once 'inc/foot.php';
exit;
}
if (($_GET['action'] ?? '') === 'ees') csrf_check();
if(isset($_POST['name']))
{
$name=htmlspecialchars(db_escape(trim($_POST['name'])));

$bv=db_querll("SELECT * FROM `zags` WHERE `avtor`='".$ku['nick']."'");

$x=db_querll("SELECT * FROM `kolhoz_user` WHERE `nick`='$name'");
$xx=db_fetch_assoc($x);
if($ku['pol']!=1) err_game('Заявку может подать только мужчина!');
elseif(!$name) err_game('Пустые параметры!');

elseif(!db_num_rows($x)) err_game('Такого пользователя не существует!');
elseif(db_num_rows($bv)!=0) err_game('Вы уже ждёте свадьбу!<br /><small>Или время регистрации вышло, удаление просроченой заявки происходит в течении 1-2часов</small>');


elseif($xx['nick']==$ku['nick']) err_game('Вы хотите женится сам на себе?');
elseif($xx['pol']==$ku['pol']) err_game( 'Однополые браки строго запрещены!');
else{
$uid=(int)$ku['id'];
$recipient=(int)$xx['id'];
$nick=$ku['nick'];
$weddingTime=time()+60*25;
$msg='[color=violet]Здравствуй! Я хочу сделать Тебе официальное предложение руки и сердца, будь моей Любимой женой![/color]
Если согласна то в '.date("H:i:s, d-m-Y",$weddingTime-600).' приходи в загс!
С любовью '.$nick.'!';
$booked=db_tx(function () use ($uid, $recipient, $nick, $name, $weddingTime, $msg, $time) {
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
if ((int)db_val('SELECT COUNT(*) FROM `zags` WHERE `avtor` = ?', [$nick]) !== 0) return false;
if (!wallet_spend($uid, 'rubies', 200)) return false;
if (db_exec("INSERT INTO `zags` (`date`, `on`, `ona`, `onyes`, `onayes`, `avtor`) VALUES (?, ?, ?, '', '', ?)", [$weddingTime, $nick, $name, $nick]) !== 1) throw new \RuntimeException('Не удалось назначить свадьбу');
if (db_exec('INSERT INTO `kolhoz_mail` SET `id_user` = ?, `id_kont` = ?, `msg` = ?, `time` = ?, `type` = ?', [$recipient, $uid, $msg, $time, 'to']) !== 1) throw new \RuntimeException('Не удалось отправить приглашение');
if (db_exec('INSERT INTO `kolhoz_mail` SET `id_user` = ?, `id_kont` = ?, `msg` = ?, `time` = ?, `type` = ?, `read` = 1', [$uid, $recipient, $msg, $time, 'at']) !== 1) throw new \RuntimeException('Не удалось сохранить приглашение');
return true;
});
if($booked){
msg_game('Свадьба назначена на '.date("H:i:s, d-m-Y",$weddingTime-600));
} else {
wallet_refresh($ku);
if ($ku['rubies'] < 200) no_rubies(200-$ku['rubies']);
else err_game('Вы уже ждёте свадьбу!');
}
}
}
?>

<div class="event"><h1>ЗАГС</h1></div>
<div class="content">
<div class="content block">

<div>
<img width="48" height="48" src="/images/zags.png" alt="o" class="portrait"/>

            <span class="epic">ЗАГС</span> - предназначен для государственной регистрации заключения и расторжения брака.
        
    
</div>


<?php 
$action=is_string($_GET['action'] ?? null) ? trim($_GET['action']) : '';

switch($action){

default:
$x=db_row('SELECT * FROM `zags` WHERE `on` = ? OR `ona` = ? ORDER BY `id` LIMIT 1', [$ku['nick'], $ku['nick']]);

if ($x && ((int)$x['date']-600)>time()){
echo'У вас назначена свадьба c<font color="green">';

if($ku['pol']==1){
echo' '.$x['ona'].'';
}
else
{
echo' '.$x['on'].'';
};

echo'</font><br/>
День свадьбы: <font color="green">'.date("d-m-Y",$x['date']).'</font><br/>
Время: <font color="green">'.date("H:i:s",$x['date']-600).'</font><br/>
<small>Прошу не опаздывать у вас будет 10 минут на сборы!</small>';
}else{

if ($x && ((int)$x['date']-600)<=time() && (int)$x['date']>time()){
if (($ku['nick']===$x['on'] && empty($x['onyes'])) || ($ku['nick']===$x['ona'] && empty($x['onayes']))){
if($ku['nick']===$x['on']){
echo'Согласны ли вы расписаться с '.$x['ona'].'?<br/>';
}else{
echo'Согласны ли вы расписаться с '.$x['on'].'?<br/>';
};

echo '<a href="?action=ees'.csrf_q().'">Конечно</a>';

}else{
echo'Здравствуй, '.$ku['nick'].'!<br/>
Сегодня у тебя ответственный и особенный день!<br/>
Ожидай вторую половинку.<br/>';

}
}else{


if (!@$ku['brak']) {

echo'<form method="post">'.csrf_field().'<br/>
<div style="clear:both"></div>
<div class="title">
        Гос.пошлина на регистрацию брака - 200 рубинов, оплата принимается от жениха.<br/>
</div>

';
echo'<small>Введите ник того,<br />кому хотите сделать предложение:</small><br/>';
echo '<input name="name" type="text" value=""/>';
echo '<br /><input type="submit" value="Сделать"/>';
echo '</form>';

}else{

echo"Вы состоите в браке с ";
echo'<font color="green"> '.$ku['brak'].'</font>';
echo'<br/>Администрация искренне поздравляет вашу пару)<br/>';

}}}
break;



case 'ees':
$actor=(string)$ku['nick'];
$proposal=db_row('SELECT `id`, `on`, `ona` FROM `zags` WHERE `on` = ? OR `ona` = ? ORDER BY `id` LIMIT 1', [$actor, $actor]);
$result=false;
if ($proposal && $proposal['on'] !== $proposal['ona'] && ($actor === $proposal['on'] || $actor === $proposal['ona'])) {
    $result=db_tx(static function () use ($proposal, $actor): string|false {
        // Другие операции ЗАГСа сначала блокируют пользователей, затем заявку.
        $users=db_all('SELECT `id`, `nick`, `brak` FROM `kolhoz_user` WHERE `nick` IN (?, ?) ORDER BY `id` FOR UPDATE', [$proposal['on'], $proposal['ona']]);
        if (count($users) !== 2) return false;
        $byNick=[];
        foreach ($users as $user) $byNick[$user['nick']]=$user;
        if (!isset($byNick[$proposal['on']], $byNick[$proposal['ona']]) || !empty($byNick[$proposal['on']]['brak']) || !empty($byNick[$proposal['ona']]['brak'])) return false;
        $wedding=db_row('SELECT * FROM `zags` WHERE `id` = ? FOR UPDATE', [(int)$proposal['id']]);
        $now=time();
        if (!$wedding || $wedding['on'] !== $proposal['on'] || $wedding['ona'] !== $proposal['ona'] || (int)$wedding['date']-600 > $now || (int)$wedding['date'] <= $now) return false;
        $column=$actor === $wedding['on'] ? 'onyes' : ($actor === $wedding['ona'] ? 'onayes' : null);
        if ($column === null || !empty($wedding[$column])) return false;
        if (db_exec("UPDATE `zags` SET `$column` = 'yes' WHERE `id` = ? AND `$column` = ''", [(int)$wedding['id']]) !== 1) return false;
        $other=$column === 'onyes' ? 'onayes' : 'onyes';
        if (empty($wedding[$other])) return 'waiting';
        if (db_exec("UPDATE `kolhoz_user` SET `brak` = ? WHERE `id` = ? AND (`brak` = '' OR `brak` IS NULL)", [$wedding['ona'], (int)$byNick[$wedding['on']]['id']]) !== 1) throw new RuntimeException('Не удалось заключить брак');
        if (db_exec("UPDATE `kolhoz_user` SET `brak` = ? WHERE `id` = ? AND (`brak` = '' OR `brak` IS NULL)", [$wedding['on'], (int)$byNick[$wedding['ona']]['id']]) !== 1) throw new RuntimeException('Не удалось заключить брак');
        if (db_exec('DELETE FROM `zags` WHERE `id` = ?', [(int)$wedding['id']]) !== 1) throw new RuntimeException('Не удалось закрыть заявку');
        // На старых установках существует отдельная таблица объявлений chat.
        if (db_val("SHOW TABLES LIKE 'chat'") !== null) {
            $msg='Поздравим '.$wedding['ona'].' и '.$wedding['on'].' с успешным заключением брака :bravo';
            if (db_exec("INSERT INTO `chat` (`id_user`,`time`,`mother`,`type`,`msg`) VALUES (1,?,1,'komm',?)", [$now, $msg]) !== 1) throw new RuntimeException('Не удалось сообщить о браке');
        }
        return 'married';
    });
}
if ($result === 'waiting') echo 'Ваше соглашение принято! Ожидайте соглашения второй стороны!';
elseif ($result === 'married') echo '<br/>Поздравляем! Ваш брак состоялся! Теперь вы законный муж и жена!';
else echo 'Согласие недоступно.';
echo '<br/><a href="?zags">В загс</a>';
break;


};


?>

</div>
</div>
<?php  include_once 'inc/foot.php'; ?>
