<?php
echo "<div class='event'><h1>Рейтинг питомцев</h1></div>";
echo "<div class='content'>";
echo "<div class='block'>";
if(isset($_GET['status']) && ($ank['status']>0))
{
$sort='status';
$sort2='&status';
}
else
{
$sort='rating';
$sort2=NULL;
}
$k_post = db_result(db_querll('SELECT COUNT(*) FROM `Grey_Pet`'),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$num=($page-1)*$set['p_str'];

$q=db_querll('SELECT * FROM `Grey_Pet` ORDER BY '.$sort.' DESC, `rating` DESC LIMIT '.$start.', '.$set['p_str'].'');
echo "<ul>";
while($post=db_fetch_array($q))
{
$num++;
echo '<li><span class="minor"><span>'.$num.'.</span></span>';
echo "".on_k($post['id_user'])."";
echo " <a class='' href='?user=$post[id_user]'>".nc($post['id_user'])."</a> <span class='title'>".rating($post[$sort])."</span></li>";
}
echo "</ul>";
if ($k_page>1)str("?RatingPet$sort2&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>