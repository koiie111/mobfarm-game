<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
if (!isset($time)) return;
require_once 'inc/lib/talisman_rent.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['arend'], $_GET['ok'])) csrf_check();
if (($_GET['arend'] ?? null) === '1') {
    if (isset($_GET['ok'])) {
        $talismanToken=$_GET['once'] ?? null;
        $rented=talisman_rent((int)$ku['id'], $time,
            static fn(): bool => action_token_consume_tx((int)$ku['id'], 'talisman:1', $talismanToken));
        if (http_response_code() === 409) exit;
        wallet_refresh($ku);
        if ($rented) {
            $expiry=db_val('SELECT `double_res` FROM `kolhoz_user` WHERE `id` = ?', [(int)$ku['id']]);
            if ($expiry !== null) $ku['double_res']=$expiry;
            echo "<div class='feedback'><ul class='feedbackPanel'><li class='feedbackPanelINFO'><span class='feedbackPanelINFO'>Арендовано на ".time_left($ku['double_res']-$time)."</span></li></ul></div>";
        } else {
            $_SESSION['no_zkl']=max(0, 1-$ku['zkl']);
            header("Location:?shop=talisman"); exit;
        }
    } elseif ($ku['zkl']>=1) {
        $talismanActionToken=action_token_issue((int)$ku['id'], 'talisman:1');
        echo podtv("?shop=talisman&arend=1&ok".csrf_q()."&once=$talismanActionToken","?shop=talisman");
        include_once 'inc/foot.php';
    } else {
        $_SESSION['no_zkl']=max(0, 1-$ku['zkl']);
        header("Location:?shop=talisman"); exit;
    }
}
echo "<div class='event'><h1>Талисман</h1></div>
<div class='content'>
<div class='content block'>
<div>
<img width='48' height='48' src='images/talisman1.png' alt='' class='portrait'>
<span class='epic'>Талисман</span>
Повышает добычу монет и рубинов на 100%.
Сдается только в аренду.
</div>
<div style='clear:both;'></div>
<h3>Эффект</h3>
<div class='title'>
Повышает добычу монет и рубинов на 100%.
</div>
<h3>Аренда</h3>
<ul>
<img width='16' height='16' src='images/icons/tick.png' alt='o'>
<a href='?shop=talisman&arend=1'>Арендовать</a> на 3 дня
<span class='minor'>(цена <img width='16' height='16'
src='images/icons/zkl.png' alt='o'> 1 Золотой ключ)</span>
</li>
</ul>
<div class='pt'>
<img width='16' height='16' src='images/icons/cart.png' alt='o'>
<a href='?shop'>В магазин</a>
</div>
</div>
";
include_once 'inc/foot.php';
?>