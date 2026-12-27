<div class="event">
<h1>Чёрный список</h1>
</div>
<div class="content">
<div class="content block">
<ul>
<?php 
if(isset($_GET['friend']) && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['friend'])]),0)!=0 && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['friend'])]),0)==0)
{
csrf_check();
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['friend'])]),0)!=0)db_querll("DELETE FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['friend'])]);
db_querll("INSERT INTO `kolhoz_friends` SET `id_user` = '$ku[id]', `id_ank` = ?", [intval($_GET['friend'])]);
}
$q=db_querll("SELECT * FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]'");
while($post=db_fetch_array($q))
{
$ank=db_fetch_array(db_querll("SELECT * FROM `kolhoz_user` WHERE `id` = '$post[id_ank]'"));
echo "<li><span>";
echo on_k($ank['id']);
echo " <a class='' href='?user=$ank[id]'><span>".nc($ank['id'])."</span></a></span> <a href='?mail&history=$ank[id]'><img width='16' height='16' src='images/icons/correspondence.png' alt='o'></a> <a href='?blacklist&friend=$ank[id]".csrf_q()."'><img width='16' height='16' src='images/icons/favorite.png' alt='o'></a></li>";
}
echo '</ul>
<div>
</div>
<div class="pt">
<img width="16" height="16" src="images/icons/favorite.png" alt=""> <a href="?friends">Друзья</a> <img width="16" height="16" src="images/icons/ignore.png" alt=""> <span>Чёрный список</span>
</div>
<div>
</div>
</div>';
return ROUTE_RENDERED;
?>