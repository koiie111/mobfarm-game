<?php
// Просмотр склада и выпуск токенов требуют действительного игрока.
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
?>
<div class="event"><h1>Амбар</h1></div>
<?php
echo "<div class='content'>";
echo "<div class='content block'><font color='#447744'>";
if($ku['level']>=25)echo '<img width="16" height="16" src="images/icons/cart_remove.png" alt="o"> <a href="?market">Рынок</a>';
echo "</font></div></div>";

echo "<div class='content'>";
echo "<div class='content block'>";
require_once 'inc/lib/action_token.php';
require_once 'inc/lib/warehouse_sale.php';
if (isset($_GET['sell']) && isset($_GET['sell_all'])) {
    csrf_check(); http_response_code(400); exit;
}
if (isset($_GET['sell_all']) || (isset($_GET['sell']) && (int)$_GET['sell']>0)) {
    csrf_check();
    $fish=isset($_GET['fish']); $uid=(int)$ku['id']; $token=$_GET['once'] ?? null;
    $item=isset($_GET['sell_all']) ? null : (int)$_GET['sell'];
    try {
        warehouse_sale($uid,$item,$fish,$time,$token,isset($mc) ? (int)$mc['id'] : null);
    } catch (DomainException $e) {
        err_game($e->getMessage()); include_once 'inc/foot.php'; exit;
    }
    if (http_response_code()===409) exit;
    header('Location:?warehouse&'.passgen()); exit;
}
require_once __DIR__.'/lib/catalog.php';
$warehouseHasGoods = db_val('SELECT 1 FROM kolhoz_warehouse WHERE id_user = ? LIMIT 1', [(int)$ku['id']]) !== null;
$plantSaleToken=action_token_issue((int)$ku['id'], 'warehouse_sale_plant');
$fishSaleToken=action_token_issue((int)$ku['id'], 'warehouse_sale_fish');
echo "<div><h3>Овощи</h3>";
echo "<ul class='ptm'>";
$q=db_run("SELECT id, id_plant, `count` FROM kolhoz_warehouse WHERE id_user = ? AND arena = '0' AND fish = '0'", [(int)$ku['id']]);
$warehouseCatalog = db_num_rows($q) ? catalog_display_rows('plant') : [];
if(db_num_rows($q)==0)echo "<li>В амбаре нет овощей</li>";
$cm='0';
while($post=db_fetch_array($q))
{
$plant=$warehouseCatalog[(int)$post['id_plant']] ?? null;
if (!$plant || (float)$plant['count'] <= 0) {
echo "<li>Неизвестный товар (<span>".hsc((string)($post['count'] ?? ''))."</span>)</li>";
continue;
}
$d=1;
if($ku['double_res']>time()){
$d=2;
}
$m=sale_floor_ratio((string)$plant['money'],(string)$post['count'],(string)$plant['count'],$d);
echo "<li><div><img width='16' height='16' src='images/icons/tomato.png' alt='o'><span class='title'>".hsc($plant['name'])."</span> (<span>$post[count]</span>): <a href='?warehouse&tachka=$post[id]'>В тачку</a>,<a href='?warehouse&sell=$post[id]".csrf_q()."&once=$plantSaleToken'>Продать</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$m</span>
</div></li>";
$cm=sale_integer_add($cm,$m);
}
if($warehouseHasGoods)echo "<li><img alt='*' width='16' height='16' src='images/icons/money.png'> <a href='?warehouse&sell_all".csrf_q()."&once=$plantSaleToken'>Продать всё</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$cm</span></li>";
echo "</ul></div>";
echo "<div class='pt'><img width='16' height='16' src='images/icons/tomato.png' alt='*'> <a href='?buy_plant'>Купить овощи</a></div></div>";

echo "<div class='content block'>";
echo "<div><h3>Рыба</h3>";
echo "<ul class='ptm'>";
$q=db_run("SELECT id, id_plant, `count` FROM kolhoz_warehouse WHERE id_user = ? AND arena = '0' AND fish = '1'", [(int)$ku['id']]);
$warehouseCatalog = db_num_rows($q) ? catalog_display_rows('fish') : [];
if(db_num_rows($q)==0){echo "<li>В амбаре нет рыбы</li><br/>";}else{
$cm='0';
while($post=db_fetch_array($q))
{
$plant=$warehouseCatalog[(int)$post['id_plant']] ?? null;
if (!$plant || (float)$plant['count'] <= 0) {
echo "<li>Неизвестный товар (<span>".hsc((string)($post['count'] ?? ''))."</span>)</li>";
continue;
}
$m=sale_floor_ratio((string)$plant['money'],(string)$post['count'],(string)$plant['count']);
echo "<li><div><img width='16' height='16' src='images/icons/tomato.png' alt='o'><span class='title'>".hsc($plant['name'])."</span> (<span>$post[count]</span> кг): <a href='?warehouse&tachka=$post[id]'>В тачку </a>,<a href='?warehouse&sell=$post[id]&fish".csrf_q()."&once=$fishSaleToken'>Продать</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$m</span>
</div></div></li>";
$d=1;
if($ku['double_res']>time()){
$d=2;
}
$cm=sale_integer_multiply(sale_integer_add($cm,$m),(string)$d);
}
if($warehouseHasGoods)echo "<li><img alt='*' width='16' height='16' src='images/icons/money.png'> <a href='?warehouse&sell_all&fish".csrf_q()."&once=$fishSaleToken'>Продать всё</a> за <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$cm</span></li>";
echo "</ul></div></div></div></div></div>";
}
include_once 'inc/foot.php';
?>