<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/scarecrow_rent.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['arend'], $_GET['ok'])) csrf_check();
if (isset($_GET['arend']) && is_string($_GET['arend']) && in_array($_GET['arend'], ['1','2','3','4','5'], true)) {
    $arend=(int)$_GET['arend'];
    [$currency,$cena]=[1=>['money',1000],2=>['rubies',1],3=>['rubies',3],4=>['rubies',10],5=>['rubies',22]][$arend];
    if (isset($_GET['ok'])) {
        $scarecrowToken=$_GET['once'] ?? null;
        $result=scarecrow_rent((int)$ku['id'],$arend,$time,
            static fn(): bool => action_token_consume_tx((int)$ku['id'], 'scarecrow:'.$arend, $scarecrowToken));
        if (http_response_code() === 409) exit;
        wallet_refresh($ku);
        if ($result==='ok') {
            $rental=db_row('SELECT `scarecrow_time`, `scarecrow_day`, `pugach` FROM `kolhoz_user` WHERE `id` = ?',[(int)$ku['id']]);
            if ($rental) $ku=array_replace($ku,$rental);
            echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Арендовано на ".time_left($ku['scarecrow_time']-$time)."</span></li></ul></div>";
        } elseif ($result==='funds') {
            $_SESSION[$currency==='money' ? 'no_money' : 'no_rubies']=max(0,$cena-$ku[$currency]);
            header("Location:?shop=scarecrow"); exit;
        }
    } elseif ($arend!==1 || $ku['scarecrow_day']<$time) {
        if ($ku[$currency]>=$cena) {
            $scarecrowActionToken=action_token_issue((int)$ku['id'], 'scarecrow:'.$arend);
            echo podtv("?shop=scarecrow&arend=".$arend."&ok".csrf_q()."&once=$scarecrowActionToken","?shop=scarecrow");
            include_once 'inc/foot.php';
        } else {
            $_SESSION[$currency==='money' ? 'no_money' : 'no_rubies']=max(0,$cena-$ku[$currency]);
            header("Location:?shop=scarecrow"); exit;
        }
    }
}
echo "
<div class='content'>
<div class='content block'>
<div>
<img width='48' height='48' src='images/scarecrow.png' alt='' class='portrait'>
<span class='epic'>Пугало</span>
- устройство для отпугивания ворон.
Увеличивает опыт за работу на грядках и в загонах.
Сдаётся только в аренду.
</div>
<div style='clear:both;'></div>
<h3>Эффект</h3>
<div class='title'>
Повышает любой получаемый опыт на 100%.
</div>
<h3>Аренда</h3>
<ul>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=scarecrow&arend=5'>Арендовать</a> на трое суток
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 22 рубинов)</span>
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=scarecrow&arend=4'>Арендовать</a> на сутки
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 10 рубинов)</span>
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=scarecrow&arend=3'>Арендовать</a> на 5 часов
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 3 рубина)</span>
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=scarecrow&arend=2'>Арендовать</a> на 1 час
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/ruby.png' alt='o'> 1 рубин)</span>
</li>
<li>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>";
if($ku['scarecrow_day']<$time)echo "<a href='?shop=scarecrow&arend=1'>";
echo "Арендовать";
if($ku['scarecrow_day']<$time)echo "</a>";
echo " на 1 час
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/money.png' alt='o'> 1000 монет)</span>
</li>
</ul>
<div class='pt title'>
<img width='16' height='16' src='images/icons/advice.png' alt='o'>
Рекомендуется использовать совместно с <a class='epic' href='?shop=hydropinics'>Гидропоникой</a>.
</div>
<div class='pt'>
<img width='16' height='16' src='images/icons/advice.png' alt='o'>
Арендовать Пугало за монеты можно только через
12 часов после окончания предыдущего срока
аренды.";
if($ku['scarecrow_day']>$time)echo "До следующей аренды за монеты осталось: <span
class='title'>".time_left($ku['scarecrow_day']-$time)."</span>.";
echo "</div><div class='pt'>
<img width='16' height='16' src='images/icons/cart.png' alt='o'>
<a href='?shop'>В магазин</a>
</div>
</div>
";
include_once 'inc/foot.php';
?>