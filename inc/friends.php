<div class="event">
<h1>Друзья в игре</h1>
</div>
<div class="content">
<div class="content block">
<ul>
<?php 
if(isset($_GET['blacklist']) && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_user` WHERE `id` = ?", [intval($_GET['blacklist'])]),0)!=0 && db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['blacklist'])]),0)==0)
{
csrf_check();
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['blacklist'])]),0)!=0)db_querll("DELETE FROM `kolhoz_friends` WHERE `id_user` = '$ku[id]' AND `id_ank` = ?", [intval($_GET['blacklist'])]);
db_querll("INSERT INTO `kolhoz_blacklist` SET `id_user` = '$ku[id]', `id_ank` = ?", [intval($_GET['blacklist'])]);}$q=db_querll("SELECT u.`id`, u.`date_last`, u.`nick`, u.`color_nick`, u.`plat_rol_time`, u.`plat_rol`, u.`status`, u.`pol`, u.`level`, u.`iconka` FROM `kolhoz_friends` f LEFT JOIN `kolhoz_user` u ON u.`id` = f.`id_ank` WHERE f.`id_user` = ?", [(int)$ku['id']]);while($post=db_fetch_array($q))
{
$ank=$post['id'] === null ? null : $post;
if (!$ank) { echo "<li>Удалённый игрок</li>"; continue; }
echo "<li><span>";
echo on_k($ank['id'], $ank);
echo " <a class='' href='?user=$ank[id]'><span>".nc($ank['id'], $ank)."</span></a></span> <a href='?mail&history=$ank[id]'><img width='16' height='16' src='images/icons/correspondence.png' alt='o'></a> <a href='?friends&blacklist=$ank[id]".csrf_q()."'><img width='16' height='16' src='images/icons/ignore.png' alt='o'></a></li>";
}
echo '</ul>
<div>
</div>
<div class="pt">
<img width="16" height="16" src="images/icons/favorite.png" alt=""> <span>Друзья</span> <img width="16" height="16" src="images/icons/ignore.png" alt=""> <a href="?blacklist">Чёрный список</a>
</div>
<div>
</div>
</div>';
return ROUTE_RENDERED;
?>