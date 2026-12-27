<div class="event"><h1>Завершенные Госконкурсы</h1></div>
<div class="content">
<div class="content block">
<ul>
<?php
require_once __DIR__ . '/lib/catalog.php';
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_comp`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$num=($page-1)*$k_page;
$q=db_querll("SELECT * FROM `kolhoz_collective_comp` ORDER BY `id` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
$num++;
$gos=db_fetch_array(db_querll("SELECT * FROM `kolhoz_collective_gos` WHERE `id` = '$post[id_gos]'"));
$plant=catalog_plant_display((int)$gos['id_plant']) ?: false;
echo "<li><a href='?comp=$post[id]'>По госзаказу на <span class='epic'>".hsc($plant['name'])."</span></a>. <span class='minor'><span>".vremja($post['time'])."</span></span></li>";
}
echo "</ul>";
if ($k_page>1)str("?comphistory&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>