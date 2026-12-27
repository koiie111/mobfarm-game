<?php

require_once 'inc/lib/action_token.php';
if (!isset($ku['id'])) { http_response_code(403); return; }
$arenaActions = ['hp1', 'hp_all', 'LinkGetOkArena1', 'LinkGetOkArena2', 'LinkGetOkArena3', 'LinkGetOkArena4', 'LinkGetOkArena5'];
$selectedActions = array_intersect($arenaActions, array_keys($_GET));
if ($selectedActions) {
    csrf_check();
    if (count($selectedActions) !== 1) { http_response_code(400); return; }
}
$arenaUid = (int)$ku['id'];
$arenaLink = static function (string $action, int $price) use ($arenaUid, $selectedActions): string {
    if ($selectedActions) return '';
    return csrf_q().'&once='.action_token_issue($arenaUid, 'arena_stat:'.$action.':'.$price);
};
$user=$ku;
clear_arena();
$arena_o = db_fetch_array(db_query("SELECT * FROM `arena` WHERE `oponent` = '$ku[nick]'"));
$arena_w = db_fetch_array(db_query("SELECT * FROM `arena` WHERE `lider` = '$ku[nick]'"));
if($arena_o && $arena_o['oponent'] == $user['nick']) { header('Location: ?go_boy'); exit; }
if($arena_w && $arena_w['lider'] == $user['nick']) { header('Location: ?go_boy'); exit; }



$cena1 = cpgs($ku['arena1']);
$cena2 = cpgs($ku['arena2max']);
$cena3 = cpgs($ku['arena3']);
$cena4 = cpgs($ku['arena4']);
$cena5 = cpgs($ku['arena5']);
if($ku['arena2'] == 1) $hps = 10;
if($ku['arena2'] == 2) $hps = 20;
if($ku['arena2'] == 3) $hps = 30;
if($ku['arena2'] == 4) $hps = 40;
if($ku['arena2'] == 5) $hps = 50;
if($ku['arena2'] == 6) $hps = 60;
if($ku['arena2'] == 7) $hps = 70;
if($ku['arena2'] == 8) $hps = 80;
if($ku['arena2'] == 9) $hps = 90;
if($ku['arena2'] == 10) $hps = 100;
if($ku['arena2'] == 11) $hps = 110;
if($ku['arena2'] == 12) $hps = 120;
if($ku['arena2'] == 13) $hps = 130;
if($ku['arena2'] == 14) $hps = 140;
if($ku['arena2'] == 15) $hps = 150;
if($ku['arena2'] == 16) $hps = 160;
if($ku['arena2'] == 17) $hps = 170;
if($ku['arena2'] == 18) $hps = 180;
if($ku['arena2'] == 19) $hps = 190;
if($ku['arena2'] == 20) $hps = 200;
if($ku['arena2'] == 21) $hps = 210;
if($ku['arena2'] == 22) $hps = 220;
if($ku['arena2'] == 23) $hps = 230;
if($ku['arena2'] == 24) $hps = 240;
if($ku['arena2'] == 25) $hps = 250;
if($ku['arena2'] == 26) $hps = 260;
if($ku['arena2'] == 27) $hps = 270;
if($ku['arena2'] == 28) $hps = 280;
if($ku['arena2'] == 29) $hps = 290;
if($ku['arena2'] == 30) $hps = 300;
if($ku['arena2'] == 31) $hps = 310;
if($ku['arena2'] == 32) $hps = 320;
if($ku['arena2'] == 33) $hps = 330;
if($ku['arena2'] == 34) $hps = 340;
if($ku['arena2'] == 35) $hps = 350;
if($ku['arena2'] == 36) $hps = 360;
if($ku['arena2'] == 37) $hps = 370;
if($ku['arena2'] == 38) $hps = 380;
if($ku['arena2'] == 39) $hps = 390;
if($ku['arena2'] == 40) $hps = 400;
if ($ku['hp_time'] < time())
{
if(db_result(db_query("SELECT COUNT(*) FROM `kolhoz_user` WHERE `id` = '$ku[id]' AND `arena2max` < '3000'"),0))

{

db_query("UPDATE `kolhoz_user` SET `arena2`=(`arena2`+1), `hp_time`=(UNIX_TIMESTAMP()+10) WHERE `hp_time`<UNIX_TIMESTAMP() AND `id` = '$ku[id]'");
}
}else{

}
$plant=db_fetch_array(db_query("SELECT * FROM `kolhoz_plant` WHERE `id` = '$gos[id_plant]'"));
if(isset($_GET['noLinkLevelFermerUser'])) echo "<div class='feedback'><ul><li class='title'><span>Извините, но по критериям создателя боя вы не подходите!</span></li><li></li></ul></div>";
if(isset($_GET['noLinkHpFermerUser'])) echo "<div class='feedback'><ul><li class='title'><span>Извините, но у вас 0 hp !</span></li><li></li></ul></div>";
if(isset($_GET['LinkGoUserEnd'])) echo "<div class='feedback'><ul><li class='title'><span>Бой закончен, вышло время или вы проиграли!</span></li><li></li></ul></div>";
if(isset($_GET['rulesArena'])) echo "<div class='feedback'><ul><li class='title'><span>".($plant ? "Выращивайте ".hsc($plant['name'])." на грядках, собирайте урожай и грузите его в тачку. Вперёд, в бой! " : "Растение для арены пока недоступно. ")."Одно растение = 1 минута доступа к панели боя. Также необходимое растение вы можете купить в магазине дуэлей за рубины. Цена меняется в зависимости от времени. Ночью цены ниже всего. </span></li><li></li></ul></div>";
if(isset($_GET['GoLinkUserAdd'])) echo "<div class='feedback'><ul><li class='title'><span>Вы победили!</span></li><li></li></ul></div>";
if(isset($_GET['GoLinkNoRubies'])) echo "<div class='feedback'><ul><li class='title'><span>Не хватает рубинов!</span></li><li></li></ul></div>";
if(isset($_GET['GoLinkNoMoney'])) echo "<div class='feedback'><ul><li class='title'><span>Не хватает монет!</span></li><li></li></ul></div>";







echo'<div class="minor">';
echo '<div class="block"><div>';



echo '<img width="16" height="16" src="images/icons/refresh.png" alt="*"/>
<a href="?arena">Обновить</a><span class="minor">'; if($plant && $plant['id']==$ku['tachka']  && $ku['time_tachka']>$time){echo' '.time_left($ku['time_tachka']-$time).''; } echo'</span>
</div><div>
';


if (!$plant) {
    echo "Растение для арены пока недоступно. <a href='?arena&amp;rulesArena'>Правила</a>";
} else {
echo "Для боя нужны ".hsc($plant['name'])." <img width='48' height='48' src='images/plants/".(int)$plant['id'].".png' alt='o'><br/>Смена растения: "; echo vremja($gos['time']);
echo"<br/><img width='16' height='16' src='images/icons/tomato.png' alt='o'> <a href='?bbp'>Купить ".hsc($plant['name'])." за</a> <img width='16' height='16' src='images/icons/ruby.png' alt='o'><br/>";
if((int)$plant['id']!==(int)$ku['tachka'] OR $ku['time_tachka']<$time){echo'У вас нет '.hsc($plant['name']).' или закончились'; }else{
echo'
<img width="16" height="16" src="img/eye.png" alt="*"/>
<a href="?ArenaLinkHistory">История боев</a>
</div>';

echo '<img alt="" width="16" height="16" src="images/icons/rules.png"/> <a href="?arena&amp;rulesArena">Правила</a>';
$lvlnahp=($ku['level']+$ku['level'])*$ku['arena2max'];
$lvlnahprub=$ku['level']*$ku['arena2max'];
echo '<div><img width="16" height="16" src="images/icons/arrow.png" alt="o"/> <a href="?ArenaLinkBoy">Просмотр/подача заявок</a> <span class="title">('.db_result(db_query("select count(*) from `arena` "),0).')</span></div><br/>'.($ku['arena2']<$ku['arena2max']?'<div><img width="16" height="16" src="images/icons/heart.png" alt="o"/> <a href="?arena&hp1'.$arenaLink('hp1', (int)$lvlnahp).'">Восстановить</a> +10
('.$lvlnahp.' <img width="16" height="16" src="images/icons/money.png" alt="o"/>)<br><img width="16" height="16" src="images/icons/heart.png" alt="o"/> <a href="?arena&hp_all'.$arenaLink('hp_all', (int)$lvlnahprub).'">Восстановить всё</a> ('.$lvlnahprub.' <img width="16" height="16" src="images/icons/ruby.png" alt="o"/>)</div><br>':null).'';
if(isset($_GET['hp1']))
{
csrf_check();
$uid=(int)$ku['id'];
$hp=(int)$ku['arena2'];
$maxHp=(int)$ku['arena2max'];
$level=(int)$ku['level'];
$healed=db_tx(function () use ($uid, $hp, $maxHp, $level, $lvlnahp) {
    if (!action_token_consume_tx($uid, 'arena_stat:hp1:'.$lvlnahp, $_GET['once'] ?? null)) return false;
    if ($hp >= $maxHp) return false;
    if (!wallet_spend($uid, 'money', (int)$lvlnahp)) return false;
    return db_exec('UPDATE `kolhoz_user` SET `arena2` = ? WHERE `id` = ? AND CAST(`arena2` AS SIGNED) = ? AND CAST(`arena2max` AS SIGNED) = ? AND `level` = ?', [$hp+10, $uid, $hp, $maxHp, $level]) === 1;
});
if (http_response_code() === 409) return;
if (!$healed) wallet_refresh($ku);
header($healed ? "Location:?arena" : "Location:?arena&GoLinkNoMoney");
}
if(isset($_GET['hp_all']))
{
csrf_check();
$uid=(int)$ku['id'];
$hp=(int)$ku['arena2'];
$maxHp=(int)$ku['arena2max'];
$level=(int)$ku['level'];
$healed=db_tx(function () use ($uid, $hp, $maxHp, $level, $lvlnahprub) {
    if (!action_token_consume_tx($uid, 'arena_stat:hp_all:'.$lvlnahprub, $_GET['once'] ?? null)) return false;
    if ($hp >= $maxHp) return false;
    if (!wallet_spend($uid, 'rubies', (int)$lvlnahprub)) return false;
    return db_exec('UPDATE `kolhoz_user` SET `arena2` = ? WHERE `id` = ? AND CAST(`arena2` AS SIGNED) = ? AND CAST(`arena2max` AS SIGNED) = ? AND `level` = ?', [$maxHp, $uid, $hp, $maxHp, $level]) === 1;
});
if (http_response_code() === 409) return;
if (!$healed) wallet_refresh($ku);
header($healed ? "Location:?arena" : "Location:?arena&GoLinkNoRubies");
}



echo '<div><img width="16" height="16" src="images/icons/abilities.png" alt="o"/> <span class="epic">Побед </span>'; if($ku['arena_win']==NULL){echo'(0)';}else { echo'('.$ku['arena_win'].')';}echo'</div><br><div>';
echo '<ul>
<li>

<img width="16" height="16" src="images/icons/sword.png" alt="o"/> <span class="epic">Мощность</span>
<span class="title">'.$ku['arena1'].' </span>
<span class="minor">(<span>  <a href="?arena&amp;LinkGetOkArena1'.$arenaLink('LinkGetOkArena1', (int)$cena1).'"><img width="16" height="16" src="images/icons/up.png" alt="o"/></a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"/> '.$cena1.'</span>)</span>
</li><li>
<img width="16" height="16" src="images/icons/heart.png" alt="o"/>
<span class="title"><span class="epic">Живучесть </span>'.$ku['arena2'].' / '.$ku['arena2max'].'</span>';
echo '
<span class="minor">(<span>  <a href="?arena&amp;LinkGetOkArena2'.$arenaLink('LinkGetOkArena2', (int)$cena2).'"><img width="16" height="16" src="images/icons/up.png" alt="o"/></a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"/>  '.$cena2.'</span>)</span>
</li><li>
<img width="16" height="16" src="images/icons/lightning.png" alt="o"/>
<span class="epic">Критический удар</span>
<span class="title">'.$ku['arena4'].'</span>
<span class="minor">(<span>  <a href="?arena&amp;LinkGetOkArena4'.$arenaLink('LinkGetOkArena4', (int)$cena4).'"><img width="16" height="16" src="images/icons/up.png" alt="o"/></a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"/> '.$cena4.'</span>)</span>
</li><li>
<img width="16" height="16" src="images/icons/shield.png" alt="o"/>
<span class="epic">Защита</span>
<span class="title">'.$ku['arena3'].'</span>
<span class="minor">(<span>  <a href="?arena&amp;LinkGetOkArena3'.$arenaLink('LinkGetOkArena3', (int)$cena3).'"><img width="16" height="16" src="images/icons/up.png" alt="o"/></a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"/> '.$cena3.'</span>)</span>
</li><li>
<img width="16" height="16" src="images/icons/money.png" alt="o"/>
<span class="epic">Экономия</span>
<span class="title">'.$ku['arena5'].'</span>
<span class="minor">(<span>  <a href="?arena&amp;LinkGetOkArena5'.$arenaLink('LinkGetOkArena5', (int)$cena5).'"><img width="16" height="16" src="images/icons/up.png" alt="o"/></a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"/> '.$cena5.'</span>)</span>
</li>

</ul>';
////////////////////////////////////////////////////// Начало поднятия рейтинга
$arenaUpgrades = [
    1 => ['arena1', 1, $cena1], 2 => ['arena2max', 10, $cena2],
    3 => ['arena3', 1, $cena3], 4 => ['arena4', 1, $cena4], 5 => ['arena5', 1, $cena5],
];
foreach ($arenaUpgrades as $number => [$column, $increase, $price]) {
    if (!isset($_GET['LinkGetOkArena'.$number])) continue;
    csrf_check();
    $uid=(int)$ku['id'];
    $current=(int)$ku[$column];
    $upgraded=db_tx(function () use ($uid, $column, $increase, $price, $current, $number) {
        if (!action_token_consume_tx($uid, 'arena_stat:LinkGetOkArena'.$number.':'.$price, $_GET['once'] ?? null)) return false;
        if (!wallet_spend($uid, 'rubies', (int)$price)) return false;
        return db_exec("UPDATE `kolhoz_user` SET `$column` = ? WHERE `id` = ? AND CAST(`$column` AS SIGNED) = ?", [$current+$increase, $uid, $current]) === 1;
    });
    if (http_response_code() === 409) return;
    if ($upgraded) {
        header($number === 3 || $number === 4 ? "Location:?arena&".passgen() : "Location:?arena");
        exit;
    }
    wallet_refresh($ku);
    no_rubies(max(0, $price-$ku['rubies']));
}

////////////////////////////////////////////////////// Конец поднятия рейтинга


}
}
echo '</div>
</div>';
include_once 'inc/foot.php';


?>