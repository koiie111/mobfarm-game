<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/hydropinics_rent.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['arend'], $_GET['ok'])) csrf_check();
if (isset($_GET['arend']) && is_string($_GET['arend']) && in_array($_GET['arend'], ['1', '2', '3', '4'], true)) {
    $arend=(int)$_GET['arend'];
    $cena=[1=>5, 2=>10, 3=>20, 4=>30][$arend];
    if (isset($_GET['ok'])) {
        $hydropinicsToken=$_GET['once'] ?? null;
        $rented=hydropinics_rent((int)$ku['id'], $arend, $time,
            static fn(): bool => action_token_consume_tx((int)$ku['id'], 'hydropinics:'.$arend, $hydropinicsToken));
        if (http_response_code() === 409) exit;
        wallet_refresh($ku);
        if ($rented) {
            $rental=db_row('SELECT `hydropinics_time`, `hydropinics_type`, `botanik` FROM `kolhoz_user` WHERE `id` = ?', [(int)$ku['id']]);
            if ($rental) $ku=array_replace($ku, $rental);
            echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Арендовано на ".time_left($ku['hydropinics_time']-$time)."</span></li></ul></div>";
        } else {
            $_SESSION['no_rubies']=max(0, $cena-$ku['rubies']);
            header("Location:?shop=hydropinics"); exit;
        }
    } elseif ($ku['rubies'] >= $cena) {
        $hydropinicsActionToken=action_token_issue((int)$ku['id'], 'hydropinics:'.$arend);
        echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><div class='content block'><ul class='block'><li><span class='title'>Вы уверены?</span></li><li class='pt'><img alt='' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=hydropinics&arend=".$arend."&ok".csrf_q()."&once=$hydropinicsActionToken'><span> Да, подтверждаю</span></a></li><li><img alt='' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=hydropinics'><span> Нет, отказываюсь</span></a></li></ul></div>";
        include_once 'inc/foot.php';
    } else {
        $_SESSION['no_rubies']=max(0, $cena-$ku['rubies']);
        header("Location:?shop=hydropinics"); exit;
    }
}
echo "
<div class='content'>
<div class='content block'>
<div>
<img width='48' height='48' src='images/hydropinics.png' alt='' class='portrait'>
<span class='epic'>Гидропоника</span>
- установка для повышения эффективности Полива и Удобрения путем опускания корней растений в минеральный раствор.
Гидропоника выдается только в аренду.
Максимальная концентрация раствора 300%.</div>
<div style='clear:both;'></div>
<h3>Эффект</h3>
<div class='title'>Существенно сокращает время роста растения при поливе и использовании удобрений.<br>
А также увеличивает опыт, получаемый во время полива и удобрения.
</div>
<h3>Аренда</h3>
<ul>
<li><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=hydropinics&arend=1'>Арендовать</a> +50% на +5 часов <span class='minor'>(цена <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 5 рубинов)</span></li>
<li><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=hydropinics&arend=2'>Арендовать</a> +100% на +10 часов <span class='minor'>(цена <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 10 рубинов)</span></li>
<li><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=hydropinics&arend=3'>Арендовать</a> +200% на +20 часов <span class='minor'>(цена <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 20 рубинов)</span></li>
<li><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=hydropinics&arend=4'>Арендовать</a> +300% на +30 часов <span class='minor'>(цена <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 30 рубинов)</span></li>
</ul>
<h3>Примеры</h3>
<div>
1) Если вы используете удобрение Компост с Гидропоникой 300%, то время роста урожая будет сокращено не на 2 часа, а на 8 часов!
Вы также получите 40 единиц опыта вместо 10.
<br>
2) Если у Вас уже есть Гидропоника 200% на 20 часов и Вы покупаете еще Гидропонику 100% на 10 часов, в результате у Вас получится 300% на 30 часов.</div>
<div class='pt title'>
<img width='16' height='16' src='images/icons/advice.png' alt='o'> Рекомендуется использовать совместно с <a class='epic' href='?shop=scarecrow'>Пугалом</a>.
</div>
<div class='pt'>
<img width='16' height='16' src='images/icons/cart.png' alt='o'> <a href='?shop'>В магазин</a>
</div>
</div>";
include_once 'inc/foot.php';
?>