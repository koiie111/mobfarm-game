<?php 
// Просмотр склада и выпуск токенов требуют действительного игрока.
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
?>
<div class="event"><h1>Рыбный магазин</h1></div>
<?php 
echo "<div class='content'>";
echo "<div class='content block'>";
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/fish_warehouse_sale.php';
if (isset($_GET['sell']) && isset($_GET['sell_all'])) { csrf_check(); http_response_code(400); exit; }
if (isset($_GET['sell_all']) || (isset($_GET['sell']) && (int)$_GET['sell']>0)) {
    csrf_check();
    $uid=(int)$ku['id']; $token=$_GET['once'] ?? null; $fish=isset($_GET['fish']);
    $item=isset($_GET['sell_all']) ? null : (int)$_GET['sell'];
    try {
        fish_warehouse_sale($uid,$item,$fish,$time,$token,isset($mc) ? (int)$mc['id'] : null);
    } catch (DomainException $e) {
        err_game($e->getMessage()); include_once 'inc/foot.php'; exit;
    }
    if (http_response_code()===409) exit;
    header('Location:?f_warehouse&'.passgen()); exit;
}
$fishWarehouseSaleToken=action_token_issue((int)$ku['id'], 'fish_warehouse_sale');
echo "<div><h3>Рыба</h3>";
echo "<ul class='ptm'>";
$q=db_querll("SELECT * FROM `kolhoz_warehouse_f` WHERE `id_user` = '$ku[id]' AND `arena` = '0' AND `fish` = '0'");
if(db_num_rows($q)==0)echo "<li>В магазине нет рыбы</li>";
$cm='0';
while($post=db_fetch_array($q))
{
$plant=db_fetch_array(db_querll("SELECT * FROM `kolhoz_fish` WHERE `id` = '$post[id_plant]'"));
if (!$plant || (float)$plant['count'] <= 0) {
echo "<li>Неизвестный товар (<span>".hsc((string)($post['count'] ?? ''))."</span>)</li>";
continue;
}
$d=1;
if($ku['double_res']>time()){
$d=2;
}
$m=sale_floor_ratio((string)$plant['money'],(string)$post['count'],(string)$plant['count'],$d);
echo "<li><div><img width='16' height='16' src='images/icons/fish.png' alt='o'><span class='title'>".hsc($plant['name'])."</span> (<span>$post[count]</span>):
<a href='?f_warehouse&sell=$post[id]".csrf_q()."&once=$fishWarehouseSaleToken'>Продать</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$m</span>
</div></li>";
$cm=sale_integer_add($cm,$m);
}
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_warehouse_f` WHERE `id_user` = '$ku[id]'"),0)!=0)echo "<li><img alt='*' width='16' height='16' src='images/icons/money.png'> <a href='?f_warehouse&sell_all".csrf_q()."&once=$fishWarehouseSaleToken'>Продать всё</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$cm</span></li>";
echo "</ul></div>";

echo "<div class='content block'>";


echo "<div class='content block'>";
echo "<ul class='ptm'>";
$q=db_querll("SELECT * FROM `kolhoz_warehouse` WHERE `id_user` = '$ku[id]' AND `arena` = '0' AND `fish` = '1'");
if(db_num_rows($q)==0){echo "<li></li><br/>";}else{
$cm='0';
while($post=db_fetch_array($q))
{echo "<li><div>
</div></div></li>";

$d=1;
if($ku['double_res']>time()){
$d=2;
}

}
echo "</ul>



</div></div></div></div></div>";
}
include_once 'inc/foot.php';
?>