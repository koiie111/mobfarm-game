<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/animal_bulk_purchase.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['buy'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $selected=(int)($_GET['select'] ?? 0); $id=(int)$_GET['buy'];
    $scope='pet_purchase:' . $id . ':' . $selected;
    [$bought,$short]=animal_single_purchase($uid,'pet',$selected,$time,$id,static fn(): bool => action_token_consume_tx($uid,$scope,$once));
    if (http_response_code()===409) return;
    if (!$bought && $short!=='0') $_SESSION['no_money']=$short;
    header('Location:?mypetfarm&'.passgen());
    exit;
}
if(isset($_GET['mypetfarm']) && isset($_GET['buy']) && intval($_GET['buy'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id` = ? AND `id_user` = ? AND `id_pet` = '0'", [intval($_GET['buy']), $ku['id']])!=0)
{
$petground=db_row("SELECT * FROM `kolhoz_petground` WHERE `id` = ? AND `id_user` = ?", [intval($_GET['buy']), $ku['id']]);
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_pet` WHERE `id` = ? AND (`level` = ? OR `level` < ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
$pet=db_row("SELECT * FROM `kolhoz_pet` WHERE `id` = ?", [intval($_GET['select'])]);
if($ku['money']>=$pet['cena'])
{
podtv("?mypetfarm&buy=$petground[id]&select=$pet[id]&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'pet_purchase:'.(int)$petground['id'].':'.(int)$pet['id']),"?mypetfarm&buy=$petground[id]");
include_once 'inc/foot.php';
}
else
{
no_money($pet['cena']-$ku['money']);
}
}
echo '<div class="event"><h1>Магазин животных</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_pet`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_pet` ORDER BY `level` ASC LIMIT $start, $set[p_str]");

echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/pets/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mypetfarm&buy=$petground[id]&select=$post[id]'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)."<span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='minor small'><span>".hsc($post['work'])."</span>, доход: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>$post[money]</span></span>, опыт за одно кормление: <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>$post[rating]</span></div></li>";
}
if ($k_page>1)str("?mypetfarm&buy=$petground[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
}
?>
