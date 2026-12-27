<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/../lib/action_token.php';
// Сохраняем порядок округления старой почасовой цены в списке и при списании.
$arenaPrice = static function (array $item): ?int {
    $quantity = (int)$item['count'];
    if ($quantity <= 0) return null;
    return (int)floor($item['money'] / $quantity * ((int)date('h') + 1));
};
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_plant`"),0);       $k_page=k_page($k_post,$set['p_str']); $page=page($k_page); $start=$set['p_str']*$page-$set['p_str'];
echo "<div class='event'><h1>Магазин овощей</h1></div>";
echo "<div class='content'>";
echo "<div class='block'>";
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_plant` WHERE `id` = ?", [intval($_GET['select'])]),0)!=0)
{
csrf_check();
$plant=db_fetch_array(db_query("SELECT * FROM `kolhoz_plant` WHERE `id` = ?", [intval($_GET['select'])]));
$count=300;
$cena=$arenaPrice($plant);
if ($cena === null) { http_response_code(409); exit; }
$uid=(int)$ku['id'];
$plantId=(int)$plant['id'];
$arenaShopToken=$_GET['once'] ?? null;
$bought=db_tx(function () use ($uid, $plantId, $count, $cena, $arenaShopToken) {
    // Блокировка игрока сериализует также бесплатные покупки и создание строки склада.
    if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
    if (!action_token_consume_tx($uid, 'arena_buy_plant', $arenaShopToken)) return false;
    if ($cena > 0 && !wallet_spend($uid, 'rubies', $cena)) return false;
    $warehouse=db_row('SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `id_plant` = ? AND `arena` = \'0\' LIMIT 1 FOR UPDATE', [$uid, $plantId]);
    if ($warehouse !== null) {
        if (db_exec('UPDATE `kolhoz_warehouse` SET `shop` = \'1\', `count` = `count` + ? WHERE `id` = ?', [$count, (int)$warehouse['id']]) !== 1) throw new \RuntimeException('Не удалось обновить склад');
    } else {
        if (db_exec('INSERT INTO `kolhoz_warehouse` SET `shop` = \'1\', `id_plant` = ?, `id_user` = ?, `count` = ?, `arena` = \'0\'', [$plantId, $uid, $count]) !== 1) throw new \RuntimeException('Не удалось добавить товар');
    }
    return true;
});
if (http_response_code() === 409) exit;
if ($bought) {
    msg_game('Товар успешно куплен.');
} else {
    wallet_refresh($ku);
    no_rubies(max(0, $cena-$ku['rubies']));
}

}

if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_plant` ORDER BY `level` ASC LIMIT $start, 10");
$arenaShopPageToken=action_token_issue((int)$ku['id'], 'arena_buy_plant');
echo "<ul>";
while($post=db_fetch_array($q))
{
$count=300;
$cena=$arenaPrice($post);
if ($cena === null) continue;
echo "<li style='padding-bottom:8px'><div><img width='16' height='16' src='images/icons/tomato.png' alt='o'> <a href='?bbp&select=$post[id]&page=$page".csrf_q()."&once=$arenaShopPageToken'>".hsc($post['name'])."</a><span class='small minor'>, <span>"; echo $count; echo"</span> шт. = 5ч. боя, цена: <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span>$cena</span></span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?bbp&",$k_page,$page); // Вывод страни
echo "<br/><a href='?arena'>на арену</a></div>";
include_once 'inc/foot.php';
?>