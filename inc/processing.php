<?php 
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['med']) || (int)$ku['id'] < 1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';

$processingPackages = ['1' => [10, 1], '2' => [50, 5], '3' => [100, 10]];
$processingAction = $_GET['processing'] ?? '';
if (!is_string($processingAction) || ($processingAction !== '' && !isset($processingPackages[$processingAction]))) {
    http_response_code(400);
    exit;
}
if ($processingAction !== '') {
    csrf_check();
    foreach (array_keys($_GET) as $processingParam) {
        if (!in_array($processingParam, ['almaznaya', 'processing', 'once', 't'], true)) {
            http_response_code(400);
            exit;
        }
    }
    [$processingHoney, $processingKeys] = $processingPackages[$processingAction];
    $processingUid = (int)$ku['id'];
    $processingToken = $_GET['once'] ?? null;
    $processingChanged = db_tx(function () use ($processingUid, $processingHoney, $processingKeys, $processingToken) {
        $processingUser = db_row('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$processingUid]);
        if (!$processingUser || !action_token_consume_tx($processingUid, 'processing_honey', $processingToken)) return false;
        $processingCount = db_exec('UPDATE `kolhoz_user` SET `med` = `med` - ? WHERE `id` = ? AND `med` >= ?', [$processingHoney, $processingUid, $processingHoney]);
        if ($processingCount < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось списать мёд');
        if ($processingCount === 0) return false;
        wallet_add($processingUid, 'zkl', $processingKeys);
        return true;
    });
    if ($processingChanged) {
        header('location:?almaznaya&processing');
        exit;
    }
    if (http_response_code() === 409) exit;
}

$processingPageToken = (int)$ku['med'] >= 10 ? action_token_issue((int)$ku['id'], 'processing_honey') : '';
echo '<div class="event"><h1><a href="?paseka">Пасека</a> / Мастерская</h1></div>' . "\n";
echo '<div class="content"><div class="block">' . "\n";

echo '<img width="48" height="48" src="images/admm/master.png" alt="o" class="portrait"/>'."\n";
echo '<li>Здравствуйте, <span class="title">'.hsc($ku['nick']).'</span>! У вас <img width="16" height="16" src="images/icons/honey.png" alt="o"/> <span class="title">'.$ku['med'].'</span> л мёда.</li>'."\n";
echo '<li>Здесь можно обменять мёд на золотые ключи.</li>'."\n";

echo '<div style="padding:4px;">'."\n";
if($ku['med']>=10){echo '<li><img width="16" height="16" src="images/admm/hammer.png" alt="o"/> <a href="?almaznaya&processing=1&once='.$processingPageToken.csrf_q().'">Сделать</a> <img width="16" height="16" src="images/icons/zkl.png" alt="o"/> 1 ключ из <img width="16" height="16" src="images/icons/honey.png" alt="o"/> 10 л мёда.</li>'."\n";}
if($ku['med']>=50){echo '<li><img width="16" height="16" src="images/admm/hammer.png" alt="o"/> <a href="?almaznaya&processing=2&once='.$processingPageToken.csrf_q().'">Сделать</a> <img width="16" height="16" src="images/icons/zkl.png" alt="o"/> 5 ключей из <img width="16" height="16" src="images/icons/honey.png" alt="o"/> 50 л мёда.</li>'."\n";}
if($ku['med']>=100){echo '<li><img width="16" height="16" src="images/admm/hammer.png" alt="o"/> <a href="?almaznaya&processing=3&once='.$processingPageToken.csrf_q().'">Сделать</a> <img width="16" height="16" src="images/icons/zkl.png" alt="o"/> 10 ключей из <img width="16" height="16" src="images/icons/honey.png" alt="o"/> 100 л мёда.</li>'."\n";}
echo '</div>'."\n";

echo '</div></div>'."\n";
include_once('inc/foot.php');
exit;
?>