<?php 
$sort='money';
$img='money.png';
if(isset($_GET['rubies']))
{
$sort='rubies';
$img='ruby.png';
if(isset($_GET['week']))$sort='rubies_week';
}
echo "<div class='event'><h1><a href='?collective=$ct[id]&cash'>Касса</a> / Рейтинг</h1></div>";
?>
<div class="content">
<div class="content block">
<ul>
<?php 
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_user` WHERE `id_collective` = '$ct[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_collective_user` WHERE `id_collective` = '$ct[id]' ORDER BY `$sort` DESC LIMIT $start, $set[p_str]");
echo "<ul>";
while($post=db_fetch_array($q))
{
$uuk=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_user]'"));
echo "".on_k($uuk['id'])."";
echo " <a class='' href='?user=$uuk[id]'>".nc($uuk['id'])."</a>  <span class='title'><img width='16' height='16' src='images/icons/$img' alt='o'> <span class='title'>$post[$sort]</span></span><br></li>";
}
echo "</ul>";
if ($k_page>1)str("?collective=$ct[id]&cash&rating&".(isset($_GET['rubies'])?"rubies":"money")."".(isset($_GET['rubies']) && isset($_GET['week'])?"&week":null)."&",$k_page,$page); // Вывод страниц

echo "<div class='pt'>\n
<ul>\n
<li><img width='16' height='16' src='images/icons/ruby.png' alt='o'> ".($sort!='rubies'?"<a href='?collective=$ct[id]&cash&rating&rubies'>":"<span>")."Рейтинг по рубинам за всё время".($sort!='rubies'?"</a>":"</span>")."</li>\n
<li><img width='16' height='16' src='images/icons/clock.png' alt='o'> ".($sort!='rubies_week'?"<a href='?collective=$ct[id]&cash&rating&rubies&week'>":"<span>")."Рейтинг по рубинам за неделю".($sort!='rubies_week'?"</a>":"</span>")."</li>\n
<li><img width='16' height='16' src='images/icons/money.png' alt='o'> ".($sort!='money'?"<a href='?collective=$ct[id]&cash&rating&money'>":"<span>")."Рейтинг по монетам".($sort!='money'?"</a>":"</span>")."</li>\n
</ul>\n
</div>\n
</div>\n";
include_once 'inc/foot.php';
?>