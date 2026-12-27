<?php
require_once __DIR__ . '/lib/catalog_image.php';
echo '<div class="event"><h1>Справочник рыб</h1></div>';
echo "<div class='content'>";
echo "<div class='content block'>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_fish`"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_fish` ORDER BY `level` ASC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'>";
echo "<img width='48' height='48' src='".hsc(catalog_image('fish', $post['id']))."' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "".($ku['level']>=$post['level']?"<a href='?ozero&change_fish&select=$post[id]'>":null)."<span>".hsc($post['name'])."</span>".($ku['level']>=$post['level']?"</a>":null)." <span class='minor'>, ".($ku['level']>=$post['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$post[cena]</span></span>":"доступно с $post[level] уровня</span>")."</div><div class='small minor'> Время выращивания:
<span class='title'>".time_left($post['time'])."</span> <br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$post[money]</span>, Опыт за выращивание: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$post[rating]</span>, Прирост: <span>$post[count]</span> <span>кг</span></div></li>";
}
echo "</ul>";
if ($k_page>1)str("?help=fishs&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>