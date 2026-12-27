<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/treeground_purchase.php';
if (isset($_GET['new_petground'],$_GET['ok'])) {
    csrf_check();
    [$treegroundPurchaseBought,$treegroundPurchaseCena,$treegroundPurchaseShort]=treeground_purchase((int)$ku['id'],$_GET['once'] ?? null);
    if (http_response_code()===409) return;
    if (!$treegroundPurchaseBought) {
        if ($treegroundPurchaseShort) { wallet_refresh($ku); no_rubies(max(0,$treegroundPurchaseCena-$ku['rubies'])); }
        return;
    }
    header("Location:?mytreefarm&".passgen());
    return;
}
if (isset($_GET['new_petground']) && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]'"),0)<40) {
    $treegroundPurchaseOnce=action_token_issue((int)$ku['id'],'tree_new_ground');
    echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?mytreefarm&new_petground&ok&t='.csrf_token().'&once='.$treegroundPurchaseOnce.'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?mytreefarm"><span>
Нет, отказываюсь</span></a></li></ul>';
    include_once 'inc/foot.php';
}
?>
