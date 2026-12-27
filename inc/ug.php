<?php
if (!isset($ank, $time) || !is_array($ank) || empty($ank['id'])) { http_response_code(404); return; }
// Просмотр сада владельца из проверенного маршрутом профиля; без действий над деревьями.
$profileId = (int)$ank['id'];
echo "<div class='event'><h1><a href='?user=$profileId'>".hsc($ank['nick'])."</a> / Сады</h1></div>";
echo '<div class="content"><div class="content block"><ul>';
$trees = db_all('SELECT g.`id_pet`, g.`time`, t.`id` AS `tree_id`, t.`name` FROM `kolhoz_treeground` g LEFT JOIN `kolhoz_tree` t ON t.`id` = g.`id_pet` WHERE g.`id_user` = ? ORDER BY g.`id`', [$profileId]);
foreach ($trees as $tree) {
    $treeId = (int)$tree['id_pet'];
    $found = $tree['tree_id'] !== null;
    $image = $found ? 'images/trees/'.(int)$tree['tree_id'].'.png' : 'images/dirt_new.jpg';
    $name = $treeId === 0 ? 'Пустое место' : ($found ? hsc($tree['name']) : 'Неизвестное дерево');
    echo "<li><img width='48' height='48' src='$image' alt='' class='portrait'><div><span class='title'>$name</span>";
    if ($found && (int)$tree['time'] > $time) echo "<span class='small minor'> (Удобрения на ".time_left((int)$tree['time']-$time).")</span>";
    echo "</div><div style='clear:both'></div></li>";
}
echo '</ul></div>';
include_once 'inc/foot.php';
