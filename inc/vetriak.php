<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/windmill_rent.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['arend'], $_GET['ok'])) csrf_check();
if (isset($_GET['arend']) && is_string($_GET['arend']) && in_array($_GET['arend'], ['1','2','3','4','5'], true)) {
    $arend=(int)$_GET['arend'];
    [$currency,$cena]=[1=>['money',100000],2=>['rubies',3],3=>['rubies',9],4=>['rubies',30],5=>['rubies',66]][$arend];
    if (isset($_GET['ok'])) {
        $windmillToken=$_GET['once'] ?? null;
        $result=windmill_rent((int)$ku['id'],$arend,$time,
            static fn(): bool => action_token_consume_tx((int)$ku['id'], 'windmill:'.$arend, $windmillToken));
        if (http_response_code() === 409) exit;
        wallet_refresh($ku);
        if ($result==='ok') {
            $rental=db_row('SELECT `vetriak_time`, `vetriak_day`, `pugach`, `botanik` FROM `kolhoz_user` WHERE `id` = ?',[(int)$ku['id']]);
            if ($rental) $ku=array_replace($ku,$rental);
            echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Арендовано на ".time_left($ku['vetriak_time']-$time)."</span></li></ul></div>";
        } elseif ($result==='funds') {
            $_SESSION[$currency==='money' ? 'no_money' : 'no_rubies']=max(0,$cena-$ku[$currency]);
            header("Location:?shop=vetriak"); exit;
        }
    } elseif ($arend!==1 || $ku['vetriak_day']<$time) {
        if ($ku[$currency]>=$cena) {
            $windmillActionToken=action_token_issue((int)$ku['id'], 'windmill:'.$arend);
            echo podtv("?shop=vetriak&arend=".$arend."&ok".csrf_q()."&once=$windmillActionToken","?shop=vetriak");
            include_once 'inc/foot.php';
        } else {
            $_SESSION[$currency==='money' ? 'no_money' : 'no_rubies']=max(0,$cena-$ku[$currency]);
            header("Location:?shop=vetriak"); exit;
        }
    }
}
echo "
<div class='content'>
<div class='block'>
<div>
<img width='48' height='48' src='images/vetriak.png' alt='' class='portrait'>
<span class='epic'>Ветряк</span> 
- ветрогенератор с большой ометаемой площадью. Ускоряет все процессы на ферме. Сдаётся только в аренду.
</div>
<div style='clear:both;'></div>
<h3>Эффект</h3>
<div class='title'>
Повышает любой получаемый опыт и урожайность на 300%. 
</div>
<h3>Аренда</h3>
<ul>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=vetriak&arend=5'>Арендовать</a> на трое суток
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 66 рубинов)</span> 
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=vetriak&arend=4'>Арендовать</a> на сутки
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 30 рубинов)</span> 
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=vetriak&arend=3'>Арендовать</a> на 5 часов
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 9 рубина)</span> 
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=vetriak&arend=2'>Арендовать</a> на 1 час
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 3 рубинов)</span>  
</li>
<li>
<div class='pt title'>
<img width='16' height='16' src='images/icons/advice.png' alt='o'>
Рекомендуется использовать совместно с <a class='epic' href='?shop=hydropinics'>Гидропоникой</a>.
и <a class='epic' href='?shop=scarecrow'>Пугалом</a>. 
</div>
<div class='pt'>
<img width='16' height='16' src='images/icons/advice.png' alt='o'>
Арендовать Ветряк за монеты можно только через 
12 часов после окончания предыдущего срока
аренды.";
if($ku['vetriak_day']>$time)echo "До следующей аренды за монеты осталось: <span
class='title'>".time_left($ku['vetriak_day']-$time)."</span>.";
echo "</div><div class='pt'>
<img width='16' height='16' src='images/icons/cart.png' alt='o'>
<a href='?shop'>В магазин</a>
</div>
</div>
";
include_once 'inc/foot.php';
?>