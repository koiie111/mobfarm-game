<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/animal_bulk_purchase.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['buy_tree_all'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $selected=(int)($_GET['select'] ?? 0); $id=0;
    $scope='tree_purchase_all:' . $selected;
    [$bought,$short]=animal_bulk_purchase($uid,'tree',$selected,$time,static fn(): bool => action_token_consume_tx($uid,$scope,$once));
    if (http_response_code()===409) return;
    if (!$bought && $short!=='0') $_SESSION['no_money']=$short;
    header('Location:?mytreefarm&'.passgen());
    exit;
}
$barek_tree=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]' AND `id_pet` = '0'"),0);
if(isset($_GET['mytreefarm']) && isset($_GET['buy_tree_all']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]'"),0)!=0)
{
$petground_tree=db_fetch_array(db_query("SELECT * FROM `kolhoz_treeground` WHERE `id_user` = '$ku[id]'"));
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_tree` WHERE `id` = ? AND (`level` = ? OR `level` < ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
$pet_tree=db_row("SELECT * FROM `kolhoz_tree` WHERE `id` = ?", [intval($_GET['select'])]);

$treeBulkTotal = $pet_tree['cena'] * $barek_tree;
if($ku['money']>=$treeBulkTotal)
{
podtv("?mytreefarm&buy_tree_all&select=$pet_tree[id]&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'tree_purchase_all:'.(int)$pet_tree['id']),"?mytreefarm&buy");
echo '<div class="block">Стоимость покупки: '.hsc((string)$treeBulkTotal).' монет</div>';
include_once 'inc/foot.php';
}
else
{
no_money($treeBulkTotal-$ku['money']);
}
}
echo '<div class="event"><h1>Магазин деревьев</h1></div>';
echo "<div class='content'>";
echo "<div class='block'>";
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_tree`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_tree` ORDER BY `level` ASC LIMIT $start, $set[p_str]");

echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/trees/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mytreefarm&buy_tree_all&select=$post[id]'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)."<span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='minor small'><span>".hsc($post['work'])."</span>, доход: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>$post[money]</span></span>, опыт за одно удобрение: <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>$post[rating]</span></div></li>";
}
if ($k_page>1)str("?mytreefarm&buy_tree_all&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
}
?>
