<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/animal_sale.php';
if (isset($_GET['sell_all_t'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $id=null;
    animal_sale($uid,'tree',$id,static fn(): bool => action_token_consume_tx($uid,'tree_sale_all',$once));
    if (http_response_code()===409) return;
    header('Location:?mytreefarm&moderate&'.passgen());
    exit;
}
$barek_t=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]' AND `id_pet` > '0'"),0);
if(isset($_GET['sell_all_t']) &&  db_result(db_query("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]' AND `id_pet` > '0' "),0)!=0)
{
podtv("?mytreefarm&sell_all_t&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'tree_sale_all'),"?mytreefarm");
include_once 'inc/foot.php';
}
?>
