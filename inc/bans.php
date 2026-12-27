<div class="event">
<h1><a href='?user=<?php  echo $ank['id'];?>'><?php  echo hsc($ank['nick']);?></a> / Список нарушений</h1>
</div>
<div class="content">
<div class="block">
<ul>
<?php
if(isset($_GET['delete']) && db_result(db_query("SELECT COUNT(*) FROM `kolhoz_ban` WHERE `id` = ? AND `id_user` = '$ank[id]'", [intval($_GET['delete'])]),0)!=0 && $ku['status']==3)
{
csrf_check();
db_query("DELETE FROM `kolhoz_ban` WHERE `id_user` = '$ank[id]' AND `id` = ?", [intval($_GET['delete'])]);
}
$num=0;
$q=db_query("SELECT * FROM `kolhoz_ban` WHERE `id_user` = '$ank[id]'");
while($post=db_fetch_array($q))
{
$num++;
$us_ban=db_fetch_array(db_query("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_who]'"));
echo "<li><span class='minor'><span>$num</span>.</span><span> <span>".($post['izg']==1?'Изгнание':"Обет Молчания до ".vremja($post['time']))."</span>, выдал".($us_ban['pol']==0?'a':null)." <span>";
echo on_k($us_ban['id']);
echo "<a href='?user=$us_ban[id]'>".nc($us_ban['id'])."</a></span><span>, (".output_text($post['msg']).")</span>".($ku['status']==3?" <a href='?user=$ank[id]&bans&delete=$post[id]".csrf_q()."'>[удалить]</a>":null)."</li>";
}
if(($ku['id']==1 || $ku['status']>0) && $ku['id']!=$ank['id'])echo "<br><a href='?user=$ank[id]&ban'>[Выдать Бан]</a>";
if(($ku['id']==1 || $ku['status']==1 || $ku['status']==3) && $ku['id']!=$ank['id'])echo "<br> <a href='?user=$ank[id]&izg'>[Выдать Изгнание]</a><br>";
echo '</ul></div>';
include_once 'inc/foot.php';
?>