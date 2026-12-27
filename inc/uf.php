<?php
require_once __DIR__ . '/lib/catalog_image.php';
require_once __DIR__ . '/lib/catalog.php';
$profileId = (int)$ank['id'];
if (isset($_GET['del']) && is_admin($ku)) {
    csrf_check();
    db_exec('DELETE FROM `kolhoz_ground` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), $profileId]);
}
echo "<div class='event'><h1><a href='?user=$ank[id]'>".hsc($au['nick'])."</a> / Грядки</h1></div>";
echo '<div class="content"><div class="content block">';
if($ank['hydropinics_time']>$time)echo "<li><img width='16' height='16' src='images/icons/hydropinics.png' alt='o'> <a class='epic' href='?shop=hydropinics'>Гидропоника</a><span class='minor'> $ank[hydropinics_type]% на <span>".time_left($ank['hydropinics_time']-$time)."</span></span></li>";
if($ank['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ank['scarecrow_time']-$time)."</span></span></li>";
if($ank['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ank['time_shmel']-$time)."</span></span></li>";
if($ank['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ank['time_yastreb']-$time)."</span></span></li>";
if($ank['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ank['time_drakon']-$time)."</span></span></li>";
if($ank['id']==$ku['id']){header("Location:?myfarm"); exit;}

$profileCatalog=catalog_display_rows('plant');
$q=db_querll("SELECT * FROM `kolhoz_ground` WHERE `id_user` = '$ank[id]'");
echo "<ul>";
while($post=db_fetch_array($q))
{
$plant=null;
if($post['id_plant']!=0)$plant=$profileCatalog[(int)$post['id_plant']] ?? null;

echo "<li><img width='48' height='48' src='".(!isset($plant)?"images/dirt_new.jpg":hsc(catalog_image('plants', $plant['id'])))."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant)?"<span class='title'>Земля, готовая к посеву</span>":"<span class='title'>".hsc($plant['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Урожай через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
if(is_admin($ku))echo " <a class='small minor' href='?uf=$profileId&del=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div>";
echo "<div style='clear:both'></div></li>";
}
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
?>