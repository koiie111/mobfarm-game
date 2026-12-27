<?php
// Старому варианту арены нужны конфигурация, обработчики и схема из другого набора файлов.
$legacyArenaFields = [
    'arena_activ_talant','arena_body','arena_dostig_talant','arena_econom','arena_exp','arena_hp',
    'arena_kr','arena_sila','arena_talant','arena_win','battle_arena','battle_result','battle_count_rate',
    'battle_exit_rate','battle_hp','battle_plant_atak','battle_tomato','count_plant_atak',
];
$legacyArenaReady = isset($conf) && is_array($conf)
    && is_file(__DIR__ . '/abilities.php') && is_file(__DIR__ . '/bitva.php');
if ($legacyArenaReady) {
    foreach ($legacyArenaFields as $field) {
        if (!array_key_exists($field, $conf)) { $legacyArenaReady = false; break; }
    }
}
if ($legacyArenaReady) {
    $legacyArenaSchema = [
        'kolhoz_setting' => ['id_user', ...$legacyArenaFields],
        'kolhoz_user' => ['arena_rating','time_shark'],
        'kolhoz_warehouse' => ['tachka'],
        'kolhoz_plant' => ['id_collective','id_plant','tname','type_arena','sila'],
        'kolhoz_arena_batle' => ['winlock','loselock'],
    ];
    foreach ($legacyArenaSchema as $table => $columns) {
        $marks = implode(',', array_fill(0, count($columns), '?'));
        $count = db_val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME IN ($marks)", [$table, ...$columns]);
        if ((int)$count !== count($columns)) { $legacyArenaReady = false; break; }
    }
}
if (!$legacyArenaReady) {
    echo '<div class="event"><h1>Арена</h1></div><div class="content block">Арена пока недоступна. Попробуйте позже.</div>';
    include_once 'inc/foot.php';
    exit;
}
if(!empty($conf['battle_arena']) AND db_result(db_query("SELECT COUNT(*) FROM `kolhoz_arena_batle` WHERE `id` = '$conf[battle_arena]' AND `status`='1'"),0)!=0 AND !isset($_GET['list'])){header("Location: /arena/list"); exit;}
if(isset($_GET['exit'])){
if(!empty($conf['battle_result'])){
////Велосипед
$aren = db_fetch_array(db_query("SELECT `id_arena` FROM `kolhoz_arena_log` WHERE `id_user`='$ku[id]' ORDER by `time` DESC LIMIT 1"));
$uaren = db_fetch_array(db_query("SELECT * FROM `kolhoz_arena_batle` WHERE `id`='$aren[0]'"));
if($uaren['locked']==0){
db_query("UPDATE `kolhoz_arena_batle` SET  `locked`='1' WHERE `id`='$aren[0]' LIMIT 1");
}else{$delete=1;}
db_query("UPDATE `kolhoz_setting` SET `battle_exit_rate`='NULL',`battle_result`='NULL' WHERE `id_user`='$ku[id]' LIMIT 1");
if(isset($delete)){
db_query("DELETE FROM `kolhoz_arena_batle` WHERE `id`='$aren[0]'");
db_query("DELETE FROM `kolhoz_arena_log` WHERE `id_arena`='$aren[0]'");
}
header("Location: /myfarm/$aren[0]");exit;
}else{header("Location: /arena"); exit;}
}
if(!empty($conf['battle_result']) AND !isset($_GET['result']) AND !isset($_GET['no_rate'])){header("Location: /arena/list/result"); exit;}
/////////////////////Распределение талантов
//5 + [ваш уровень] + [количество достижений]/5 + [купленные способности]
//xp = 500+(($ku['level']-20)*20)+conf['arena_hp']*50;
$arena_dostig_talant = 5+$ku['level']+round($ku['dostig']/5);
if($arena_dostig_talant!==$conf['arena_dostig_talant']){
$razn=$arena_dostig_talant-$conf['arena_dostig_talant'];
db_query("UPDATE `kolhoz_setting` SET `arena_talant` = '".($conf['arena_talant']+$razn)."',`arena_activ_talant`='".($conf['arena_activ_talant']+$razn)."',`arena_dostig_talant`='$arena_dostig_talant' WHERE `id_user` = '$ku[id]'");
}
////////////////////
if(isset($_GET['abilities']))include_once 'inc/abilities.php';
if(isset($_GET['list']))include_once 'inc/arena_list.php';
if(isset($_GET['bitva']))include_once 'inc/bitva.php';
if(isset($mc)){
$sharkms=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '5'"));

if(isset($_GET['shark']))
{
$smelhel=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '5' AND `gaz` >= '200'"));
$arendsmel=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_ahlist` WHERE `id_user` = '$ku[id]' AND `heli` = '5'"));
if($smelhel['id'] AND (!$arendsmel OR $arendsmel['time']<$time) AND $ku['time_shark']<$time)
{//Вызов акулы
$heli=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` != '0' AND `id` = '$smelhel[id]'"));
$type=7;$gaz=200;
$arend=db_fetch_array(db_query("SELECT * FROM `kolhoz_collective_ahlist` WHERE `id_user` = '$ku[id]' AND `heli` = '5'"));
$count_tt=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '5'"),0);
require_once __DIR__ . '/lib/helicopter_rent.php';
$nt=$time+helicopter_wait_minutes((int)$mc['users'], $type, (int)$count_tt)*60;
if(!$arend)db_query("INSERT INTO `kolhoz_collective_ahlist` SET `id_user` = '$ku[id]', `heli` = '5', `time` = '$nt'");
else db_query("UPDATE `kolhoz_collective_ahlist` SET `time` = '$nt' WHERE `id` = '$arend[id]'");

$timee=3600;
db_query("UPDATE `kolhoz_user` SET `time_shark` = '".($ku["time_shark"]>$time?"".($ku["time_shark"]+$timee)."":"".($time+$timee)."")."' WHERE `id` = '$ku[id]'");

db_query("UPDATE `kolhoz_collective_heli` SET `gaz` = '".($heli['gaz']-$gaz)."' WHERE `id` = '$heli[id]'");
header("Location: /arena"); exit;
}else {header("Location: /arena"); exit;}
}
}

//require_header ('Арена');
echo "<title>Арена</title>";
echo'<div class="content">
<div class="block">';
if(isset($_GET['many_fruit'])){
echo'<div class="feedback">
<ul>
<li class="title">В Вашей тачке не достаточно овощей для битвы. Атакующих овощей должно быть не меньше <span>12</span> штук. Пополните тачку овощами из амбара.</li>
<li><img width="16" height="16" src="images/icons/warehouse.png" alt="o"/> <a href="/warehouse">В амбар</a></li>
<li class="minor">Для входа требуются овощи высокого уровня.</li>
</ul>
</div>';
}
echo"<div class='pb'><img src='images/arena.png' alt='city'></div>";
echo''.(isset($sharkms['id'])?'<img width="16" height="16" alt="o" src="images/icons/heli5n.png"/>
'.($ku['time_shark']<$time?'<a href="/arena/shark">Вызвать</a>':'<span class="epic">Акула </span><span class="minor">'.(time_left($ku['time_shark']-$time)).' (сила овощей +10%)</span>').'':null).'


<div>
<img width="16" height="16" src="images/icons/refresh.png" alt="*"/>
<a href="/arena/reflesh/'.(random_int(1000000,9999999)).'">Обновить</a><span class="minor"></span>
</div>';
if($ku['level']>=20){
$count_batle=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_arena_batle` WHERE `level`='$ku[level]' OR `level`='".($ku['level']-25)."' OR `level`='".($ku['level']+25)."' AND `status`='0'"),0);
echo'<div>
<img width="16" height="16" src="images/icons/arrow.png" alt="*"/>
<a href="/arena/bitva">Начать бой</a>

(<span>'.$count_batle.'</span>)
</div>';
}

echo '<div>
<img width="16" height="16" src="images/icons/tomato.png" alt="*"/> <a href="/arena/buy_plant">Купить овощи</a>
</div>

<div><img width="16" height="16" src="images/icons/abilities.png" alt="*"/> <a href="/arena/abilities">Способности</a></div>
<div>
<img alt="*" width="16" height="16" src="images/icons/rules.png"/> <a href="/arena'.(!isset($_GET['rules'])?'/rules':null).'">Правила</a>
</div>';
if($ku['level']>=20){
echo '<li class="pt"><span class="minor">Боевой опыт:</span> <img width="16" height="16" src="images/icons/trophy.png" alt="*"/> '.$conf['arena_exp'].'<br/>
<span class="minor">Боевой рейтинг:</span> <img width="16" height="16" src="images/icons/sword.png" alt="*"/> '.$ku['arena_rating'].'<br/>
<span class="minor">Побед на арене:</span> <img width="16" height="16" src="images/icons/sword.png" alt="*"/> '.$conf['arena_win'].'<br/>
<span class="minor">Мои способности:</span>
<span>
<img width="16" height="16" src="images/icons/sword.png" alt="Мощн" title="Мощн"/>&nbsp;<span class="title">'.$conf['arena_sila'].'</span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/heart.png" alt="Жив" title="Жив"/>&nbsp;<span class="title">'.$conf['arena_hp'].'</span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/lightning.png" alt="Крит" title="Крит"/>&nbsp;<span class="title">'.$conf['arena_kr'].'</span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/shield.png" alt="Защита" title="Защита"/>&nbsp;<span class="title">'.$conf['arena_body'].'</span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/money.png" alt="Эконом" title="Эконом"/>&nbsp;<span class="title">'.$conf['arena_econom'].'</span>&nbsp;
</span>
</span></li>';}
if(isset($_GET['rules'])){
echo'<div>
<h3>Правила</h3>
<ul class="small">
<li>Участвовать на арене можно с <span>20</span>-го уровня.</li>
<li class="pt">Состязание проходит между двумя игроками.</li>
<li class="pt">У каждого игрока есть энергия, которая может повышаться или понижаться в зависимости от используемых овощей.</li>
<li class="pt">Для боя, случайным образом набирается 20 овощей из тачки</li>
<li class="pt">Каждый овощ обладает уникальными свойствами.</li>
<li class="pt">По окончании боя победитель получает неиспользованные овощи назад. При проигрыше или ничьей овощи не возвращаются.</li>
<li class="pt">Победа повышает рейтинг игрока и боевой опыт, а проигрыш - понижает.</li>
<li class="pt">Игроки имеющие рейтинг выше 1000 получают дополнительный опыт в игре.</li>
<li class="pt">Овощи используются автоматически, игрок только выбирает текущий активный овощ.</li>
</ul>
</div>';
}

?>