<?php
require_once 'inc/lib/action_token.php';
if ((int)isset($_GET['1']) + (int)isset($_GET['2']) + (int)isset($_GET['3']) + (int)isset($_GET['4']) > 1
    || (isset($_GET['buy']) && isset($_GET['obmen']))) {
    if (isset($_GET['ok'])) csrf_check();
    http_response_code(400); exit;
}
if (isset($_GET['ok']) && (isset($_GET['buy']) || isset($_GET['obmen']))) {
    csrf_check();
    if (!isset($ku,$mc) || !is_array($ku) || !is_array($mc) || empty($ku['id']) || empty($mc['id'])) { http_response_code(403); exit; }
    $helicopterActor=(int)$ku['id']; $helicopterCt=(int)$mc['id'];
    $helicopterExchange=isset($_GET['obmen']);
    $helicopterScope='helicopter_' . ($helicopterExchange ? 'exchange' : 'buy') . ':' . $helicopterCt . ':4';
    $helicopterOnce=$_GET['once'] ?? null;
    $helicopterResult=helicopter_purchase($helicopterCt, 4, $helicopterExchange, $helicopterActor,
        static fn(): bool => action_token_consume_tx($helicopterActor, $helicopterScope, $helicopterOnce));
    if (http_response_code() === 409) exit;
    if ($helicopterResult==='ok') echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Вертолёт \"Гром\" успешно куплен!</span></li></ul></div>";
    elseif ($helicopterResult==='money') no_rubies_ct(max(0, ($helicopterExchange ? 5000 : 25000)-$mc['rubies']));
    elseif ($helicopterResult==='place') err_game('В колхозном ангаре нет свободных площадок!');
    elseif ($helicopterResult==='missing') err_game('В колхозном ангаре нет нужных вертолётов.');
    else err_game($helicopterExchange ? 'Не удалось обменять вертолёты.' : 'Не удалось купить вертолёт.');
}
if (isset($_GET['obmen']) && !isset($_GET['ok']) && isset($ku,$mc,$mcu) && is_array($ku) && !empty($ku['id']) && $mc && $mcu['status']==1) {
    $cena=5000;
    if ($mc['rubies'] >= $cena) {
        if (db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '1'"),0)!=0 && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '2'"),0)!=0 && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = '$mc[id]' AND `heli` = '3'"),0)!=0) {
            $helicopterConfirmToken=action_token_issue((int)$ku['id'], 'helicopter_exchange:' . (int)$mc['id'] . ':4');
            podtv("?shop=helicopter&4&obmen&ok".csrf_q()."&once=".$helicopterConfirmToken,"?shop=helicopter&4");
            include_once 'inc/foot.php';
        } else err_game('В колхозном ангаре нет нужных вертолётов.');
    } else no_rubies_ct($cena-$mc['rubies']);
}
if (isset($_GET['buy']) && !isset($_GET['ok']) && isset($ku,$mc,$mcu) && is_array($ku) && !empty($ku['id']) && $mc && $mcu['status']==1) {
    $cena=25000;
    if ($mc['rubies'] >= $cena) {
        $helicopterConfirmToken=action_token_issue((int)$ku['id'], 'helicopter_buy:' . (int)$mc['id'] . ':4');
        echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><div class='content block'><ul class='block'><li><span class='title'>Вы уверены?</span></li><li class='pt'><img alt='' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=helicopter&4&buy&ok".csrf_q()."&once=$helicopterConfirmToken'><span> Да, подтверждаю</span></a></li><li><img alt='' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=helicopter&4'><span> Нет, отказываюсь</span></a></li></ul></div>";
        $pt=1;
    } else no_rubies_ct($cena-$mc['rubies']);
}
if(!isset($pt))echo "<div class='event'><h1>Гром</h1></div>
<div class='content'>
<div class='content block'>
<ul>
<li><span>
<img width='64' height='64' src='images/grom1.png'
alt='o' class='portrait'>
<div>
<span class='epic'>Гром</span> - универсальный вертолёт, совмещает в себе свойства трех
вертолетов: Шмель, Ястреб, Дракон.<br/>
Прилетая на ферму, вертолет оставляет после себя три бонуса, каждый из которых действует в
течение 1-го часа. За один перелет потребляет 25 тонн топлива, вместимость бака <span class='title'>2500</span> тонн.</div>
<div style='clear:both'></div>
<h3>Действие бонуса</h3>
<div>
Дает три бонуса от вертолетов: Шмель, Ястреб,
Дракон.<br/>Механизация колхоза увеличивается на 3000.
</div>
<div class='pt'>
<img width='16' height='16' src='images/icons/tick.png' alt='o'> <span>".($mc && $mcu['status']==1?"<a href='?shop=helicopter&4&buy'>":null)."Купить".(isset($mc) && $mcu['status']==1?"</a>":null)." <span>Грома</span></span>, цена: <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>25'000</span></span>
</div>
<div class='pt'><img width='16' height='16' src='images/icons/tick.png' alt='o'> ".(isset($mc) && $mcu['status']==1?"<a href='?shop=helicopter&4&obmen'>":"<span>")."Обменять Шмель, Ястреб и Дракон на Гром".(isset($mc) && $mcu['status']==1?"</a>":"</span>").", цена: <span class='title'><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>5'000</span></span></div>
</span></li>
<div class='pt minor'>
Покупать вертолёты могут только председатели колхоза из средств колхозной кассы.<br/>
Для покупки вертолёта - в колхозном ангаре должна быть свободная вертолётная площадка.
</div>
</ul>
<div class='pt'>
<img width='16' height='16' src='images/icons/cart.png' alt='o'>
<a href='?shop'>В магазин</a>
</div>
</div>";
include_once 'inc/foot.php';
?>