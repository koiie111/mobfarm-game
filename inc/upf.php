<?php
require_once __DIR__.'/lib/catalog.php';
$profileId = (int)$ank['id'];
if (isset($_GET['del']) && is_admin($ku)) {
    csrf_check();
    db_exec('DELETE FROM `kolhoz_petground` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), $profileId]);
}
if($ank['id']==$ku['id']){header("Location:?mypetfarm"); exit;}
echo "<div class='event'><h1><a href='?user=$ank[id]'>".hsc($au['nick'])."</a> / Загоны</h1></div>";
echo '<div class="content"><div class="content block">';
if($ank['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ank['scarecrow_time']-$time)."</span></span></li>";
if($ank['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ank['time_shmel']-$time)."</span></span></li>";
if($ank['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ank['time_yastreb']-$time)."</span></span></li>";
if($ank['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ank['time_drakon']-$time)."</span></span></li>";

echo "<ul>";
$profileCatalog=catalog_display_rows('pet');
$q=db_querll("SELECT * FROM `kolhoz_petground` WHERE `id_user` = '$ank[id]'");
while($post=db_fetch_array($q))
{
$pet=$profileCatalog[(int)$post['id_pet']] ?? null;
echo "<li><img width='48' height='48' src='".(!$pet?"images/dirt_new.jpg":"images/pets/$pet[id].png")."' alt='o' class='portrait'>";
echo "<div>";
echo "<span class='title'>".($post['id_pet']==0?"Пустой загон":($pet?hsc($pet['name']):"Неизвестное животное"))."</span>";
if($post['time']>$time)echo "<span class='small minor'>(Кормление через ".time_left($post['time']-$time).")</span>";
if(is_admin($ku))echo " <a class='small minor' href='?upf=$profileId&del=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div>";
echo "<div style='clear:both'></div></li>";
}
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
?>
