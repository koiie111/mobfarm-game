<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/animal_sale.php';
if (isset($_GET['sell_all'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $id=null;
    animal_sale($uid,'pet',$id,static fn(): bool => action_token_consume_tx($uid,'pet_sale_all',$once));
    if (http_response_code()===409) return;
    header('Location:?mypetfarm&moderate&'.passgen());
    exit;
}
$barek_sell=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]' AND `id_pet` > '0'"),0);
if(isset($_GET['sell_all']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]' AND `id_pet` > '0'"),0)!=0)
{
podtv("?mypetfarm&sell_all&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'pet_sale_all'),"?mypetfarm");
include_once 'inc/foot.php';
}
?>
