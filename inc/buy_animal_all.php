<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/animal_bulk_purchase.php';
require_once 'inc/lib/action_token.php';
if (isset($_GET['buy_all'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $once=$_GET['once'] ?? null; $selected=(int)($_GET['select'] ?? 0); $id=0;
    $scope='pet_purchase_all:' . $selected;
    [$bought,$short]=animal_bulk_purchase($uid,'pet',$selected,$time,static fn(): bool => action_token_consume_tx($uid,$scope,$once));
    if (http_response_code()===409) return;
    if (!$bought && $short!=='0') $_SESSION['no_money']=$short;
    header('Location:?mypetfarm&'.passgen());
    exit;
}
$barek=db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]' AND `id_pet` = '0'"),0);
if(isset($_GET['mypetfarm']) && isset($_GET['buy_all']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE  `id_user` = '$ku[id]' AND `id_pet` = '0'"),0)!=0)
{
$petground_all=db_fetch_array(db_query("SELECT * FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]'"));
if(isset($_GET['select']) && intval($_GET['select'])!=NULL && (int)db_val("SELECT COUNT(*) FROM `kolhoz_pet` WHERE `id` = ? AND (`level` = ? OR `level` < ?)", [intval($_GET['select']), $ku['level'], $ku['level']])!=0)
{
$pet_all=db_row("SELECT * FROM `kolhoz_pet` WHERE `id` = ?", [intval($_GET['select'])]);
if($ku['money']>=$pet_all['cena']*$barek)
{
podtv("?mypetfarm&buy_all&select=$pet_all[id]&ok".csrf_q()."&once=".action_token_issue((int)$ku['id'],'pet_purchase_all:'.(int)$pet_all['id']),"?mypetfarm&buy_all");
echo '<div class="block">Стоимость покупки: '.hsc((string)($pet_all['cena'] * $barek)).' монет</div>';
include_once 'inc/foot.php';
}
else
{
no_money($pet_all['cena']*$barek-$ku['money']);
}
}
echo '<div class="event"><h1>Магазин животных</h1></div>';
echo "<div class='content'>";
echo "<div class='block'>";
$k_post = db_result(db_query("SELECT COUNT(*) FROM `kolhoz_pet`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_query("SELECT * FROM `kolhoz_pet` ORDER BY `level` ASC LIMIT $start, $set[p_str]");

echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='images/pets/$post[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?mypetfarm&buy_all&select=$post[id]'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)."<span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='minor small'><span>".hsc($post['work'])."</span>, доход: <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span
class='title'>$post[money]</span></span>, опыт за одно кормление: <img width='16' height='16' src='images/icons/experience.png' alt='o'>
<span>$post[rating]</span></div></li>";
}
if ($k_page>1)str("?mypetfarm&buy_all&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
}
?>