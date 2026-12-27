<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
if (!isset($ank) || !is_array($ank) || !isset($ank['id']) || (int)$ank['id']<1) { http_response_code(404); return; }
require_once 'inc/lib/transfer.php';
require_once 'inc/lib/action_token.php';
if(isset($_POST['ok']) && $_POST['mdp']==$ku['mdp'] && intval($_POST['sum'])>0 && $ank['id']!=$ku['id'])
{
$summ=intval($_POST['sum']);
$euroTransferToken=$_POST['once'] ?? null;
$euroTransferTransferred=transfer_currency($ku, $ank, 'euro', $summ, (int)$time,
    static fn(): bool => action_token_consume_tx((int)$ku['id'], 'transfer:euro:'.(int)$ank['id'], $euroTransferToken));
if (http_response_code() === 409) exit;
if ($euroTransferTransferred) {
msg_game("Передача успешно завершена");
} else {
wallet_refresh($ku);
no_euro(max(0, $summ-$ku['euro']));
}
}

echo "<div class='event'><h1>Передача Евро</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
$euroTransferActionToken=action_token_issue((int)$ku['id'], 'transfer:euro:'.(int)$ank['id']);
echo "Введите количество евро:</span><br/><form method='post'>".csrf_field()."<input type='hidden' name='once' value='$euroTransferActionToken'>";
echo "<input type='text' name='sum' value=''><input type='hidden' name='mdp' value='$ku[mdp]'><br/>";
echo "<input type='submit' name='ok' value='Передать'>";
echo "</form></div>";
include_once 'inc/foot.php';
?>