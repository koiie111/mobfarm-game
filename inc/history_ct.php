<?php
if (!isset($ct['id'], $ct['name'])) return;
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / История</h1></div>";
echo '<div class="content">
<div class="content block">';
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_collective_history` WHERE `id_collective` = '$ct[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$num=($page-1)*$k_page;
$q=db_querll("SELECT * FROM `kolhoz_collective_history` WHERE `id_collective` = '$ct[id]' ORDER BY `time` DESC LIMIT $start, 10");
echo "<ul>";
while($post=db_fetch_array($q))
{
$num++;
$ank=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_user]'"));
$au=$ank;
$who=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_who]'"));
$whou=$who;
if(($au['pol'] ?? 1)==1)$post['status_name']='колхозник';else $post['status_name']='колхозница';
if($post['status']==1)$post['status_name']='председатель';
elseif($post['status']==2)$post['status_name']='зампред';
elseif($post['status']==3)$post['status_name']='агроном';
elseif($post['status']==4)$post['status_name']=(($au['pol'] ?? 1)==1?'бригадир':'хозяйка');
elseif($post['status']==5)$post['status_name']='староста';
elseif($post['status']==6)$post['status_name']=(($au['pol'] ?? 1)==1?'механизатор':'товаровед');
echo "<li>";
if($post['type']=='in')
{
echo "<span>";
echo $who ? on_k($who['id'])."<a href='?user=$who[id]'><span>".nc($who['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> <span>принял".(($whou['pol'] ?? 1)==0?'a':null)." в колхоз</span> <span>".hsc($ct['name'])."</span> <span>";
echo $ank ? on_k($ank['id'])."<a href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a>" : 'Удалённый игрок';
echo "</span>";
}
elseif($post['type']=='out')
{
if($post['dei']=='user')
{
echo "<span>";
echo $ank ? on_k($ank['id'])."<a href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> <span>покинул".(($whou['pol'] ?? 1)==0?'a':null)." колхоз</span> <span>".hsc($ct['name'])."</span>";
}
else
{
echo "<span>";
echo $who ? on_k($who['id'])."<a href='?user=$who[id]'><span>".nc($who['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> <span>исключил".(($whou['pol'] ?? 1)==0?'a':null)." из колхоза</span> <span>".hsc($ct['name'])."</span> <span>";
echo $ank ? on_k($ank['id'])."<a href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a>" : 'Удалённый игрок';
echo "</span>";
}
}
elseif($post['type']=='st_up')
{
echo "<span>";
echo $who ? on_k($who['id'])."<a href='?user=$who[id]'><span>".nc($who['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> <span>повысил".(($whou['pol'] ?? 1)==0?'a':null)."</span> <span>";
echo $ank ? on_k($ank['id'])."<a href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> до <span>$post[status_name]</span>";
}
elseif($post['type']=='st_down')
{
echo "<span>";
echo $who ? on_k($who['id'])."<a href='?user=$who[id]'><span>".nc($who['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> <span>понизил".(($whou['pol'] ?? 1)==0?'a':null)."</span> <span>";
echo $ank ? on_k($ank['id'])."<a href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a>" : 'Удалённый игрок';
echo "</span> до <span>$post[status_name]</span>";
}
echo " <span class='minor'><span>".vremja($post['time'])."</span></span></li>";
}
echo "</ul>";
if ($k_page>1)str("?collective=$ct[id]&selsovet&history&",$k_page,$page); // Вывод страниц
echo "</div>";
include_once 'inc/foot.php';
?>