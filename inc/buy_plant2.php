<?php
// Покупки и выпуск токенов требуют действительного контекста игрока.
if (!isset($ku) || !is_array($ku) || empty($ku['id']) || !isset($ku['level'])) { http_response_code(403); return; }
require_once 'inc/lib/produce_shop.php';
require_once 'inc/lib/action_token.php';
echo "<div class='event'><h1>Книга рецептов</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_plant2` WHERE `id` = ? AND (`level` < ? OR `level` = ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
csrf_check();
$plant2=db_row("SELECT * FROM `kolhoz_plant2` WHERE `id` = ?", [intval($_GET['select'])]);
$count=100;
$cena=(($plant2['cena']*$count)/100)*115;
$cena=floor($cena);
$token=$_GET['once'] ?? null;
$bought=produce_shop_buy((int)$ku['id'], 'recipe', (int)$plant2['id'], (int)$cena, $count,
    static fn(): bool => action_token_consume_tx((int)$ku['id'], 'buy_recipe', $token));
if (http_response_code() === 409) exit;
if ($bought) {
msg_game('Рецепт выбран');
} else {
wallet_refresh($ku);
no_rubies(max(0, $cena-$ku['rubies']));
}

}
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_plant2`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_plant2` ORDER BY `level` ASC LIMIT $start, 10");
$pageToken=action_token_issue((int)$ku['id'], 'buy_recipe');
echo "<ul>";
while($post=db_fetch_array($q))
{
$count=100;
$cena=(($post['cena']*$count)/100)*115;
$cena=floor($cena);
echo "<li style='padding-bottom:8px'><div><img width='16' height='16' src='images/icons/tomato.png' alt='o'> ".($post['level']<=$ku['level']?"<a href='?buy_plant2&select=$post[id]&page=$page".csrf_q()."&once=$pageToken'>":"<span>")."".hsc($post['name'])."".($post['level']<=$ku['level']?"</a>":"</span>")."<span class='small minor'>, <span>100</span> шт., цена: <img width='16' height='16' src='images/icons/money.png' alt='o'><span>$cena</span></span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?buy_plant2&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>