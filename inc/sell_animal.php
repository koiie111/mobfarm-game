<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/animal_sale.php';
if (isset($_GET['sell'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $id=(int)$_GET['sell'];
    animal_sale($uid,'pet',$id,static fn(): bool => action_token_consume_tx($uid,'pet_sale:'.$id,$once));
    if (http_response_code()===409) return;
    header('Location:?mypetfarm&moderate&'.passgen());
    exit;
}
if(isset($_GET['sell']) && intval($_GET['sell'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id` = ? AND `id_user` = ? AND `id_pet` != '0'", [intval($_GET['sell']), $ku['id']])!=0)
{
$petground=db_row("SELECT * FROM `kolhoz_petground` WHERE `id` = ? AND `id_user` = ?", [intval($_GET['sell']), $ku['id']]);
$pet=db_fetch_array(db_querll("SELECT * FROM `kolhoz_pet` WHERE `id` = '$petground[id_pet]'"));
podtv("?mypetfarm&sell=$petground[id]&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'pet_sale:'.(int)$petground['id']),"?mypetfarm");
include_once 'inc/foot.php';
}
?>
