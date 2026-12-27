<?php
require_once __DIR__ . '/lib/catalog_image.php';
$profileId = (int)$ank['id'];
if (isset($_GET['del']) && is_admin($ku)) {
    csrf_check();
    db_exec('DELETE FROM `kolhoz_mest` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), $profileId]);
}
echo "<div class='event'><h1><a href='?user=$ank[id]'>".hsc($au['nick'])."</a> / Работа</h1></div>";
echo '<div class="content"><div class="content block">';
if($ank['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ank['scarecrow_time']-$time)."</span></span></li>";
if($ank['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ank['time_drakon']-$time)."</span></span></li>";
if($ank['id']==$ku['id']){header("Location:?mywork"); exit;}

$q=db_run('SELECT m.id, m.time, w.id AS work_id, w.name AS work_name
    FROM kolhoz_mest m LEFT JOIN kolhoz_works w ON w.id = m.id_plant AND m.id_plant != 0
    WHERE m.id_user = ?', [(int)$ank['id']]);
echo "<ul>";
while($post=db_fetch_array($q))
{
$plant=$post['work_id'] === null ? null : ['id'=>$post['work_id'], 'name'=>$post['work_name']];

echo "<li><img width='48' height='48' src='".(!isset($plant)?"images/work.png":hsc(catalog_image('works', $plant['id'])))."' alt='o' class='portrait'>";
echo "<div>";
echo "".(!isset($plant)?"<span class='title'>Работа не выбрана</span>":"<span class='title'>".hsc($plant['name'])."</span>".($post['time']>$time?"<span class='small minor'> (Конец работы через <span> ".time_left($post['time']-$time)."</span>)</span>":null)."")."";
if(is_admin($ku))echo " <a class='small minor' href='?uw=$profileId&del=$post[id]".csrf_q()."'>[удалить]</a>";
echo "</div>";
echo "<div style='clear:both'></div></li>";
}
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';
?>