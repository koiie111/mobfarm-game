<?php
echo "<div class='content'>";
echo "<div class='block'>";
$onlineSince = time()-600;
$onlineFilter = isset($_GET['kolhoz'])
    ? ' AND NOT EXISTS (SELECT 1 FROM kolhoz_collective_user c WHERE c.id_user = u.id)' : '';
$k_post = db_val("SELECT COUNT(*) FROM kolhoz_user u WHERE date_last > ?$onlineFilter", [$onlineSince]);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];

$onlineColumns = 'u.id, u.date_last, u.nick, u.color_nick, u.plat_rol_time, u.plat_rol, u.status, u.pol, u.level, u.iconka';
if (isset($_GET['admin'])) {
    $q = db_run("SELECT $onlineColumns FROM kolhoz_user u WHERE u.status > 0$onlineFilter ORDER BY u.date_last DESC");
} else {
    $q = db_run("SELECT $onlineColumns FROM kolhoz_user u WHERE u.date_last > ?$onlineFilter LIMIT ?, ?", [$onlineSince, $start, $set['p_str']]);
}
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li><span>";
echo "".on_k($post['id'], $post)."";
echo " <a class='' href='?user=$post[id]'><span>".nc($post['id'], $post)."</span></a></span> <span class='title'>$post[level]</span></li>";
}
echo "</ul>";
if(!isset($_GET['admin']) && $k_page>1)str("?online".(isset($_GET['kolhoz'])?"&kolhoz":null)."&",$k_page,$page); // Вывод страниц
echo "<div class='pt'>".(isset($_GET['admin']) || isset($_GET['kolhoz'])?"<a href='?online'>Все</a>":"<span>Все</span>")." | ".(isset($_GET['admin'])?"<span>Администрация</span>":"<a href='?online&admin'>Администрация</a>")." | ".(isset($_GET['kolhoz'])?"<span>Не в колхозе</span>":"<a href='?online&kolhoz'>Не в колхозе</a>")."</div>";
echo "</div>";
include_once 'inc/foot.php';
?>