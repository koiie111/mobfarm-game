<?php
echo "<div class='content block'>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/pugalo.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['vetriak_time']>$time)echo "<li><img width='16' height='16' src='images/vetriak.png' alt='o'> <a class='epic' href='?shop=vetriak'>Ветряк</a><span class='minor'> на <span>".time_left($ku['vetriak_time']-$time)."</span></span></li>";
if($ku['hydropinics_time']>$time)echo "<li><img width='16' height='16' src='images/icons/hydropinics.png' alt='o'> <a class='epic' href='?shop=hydropinics'>Гидропоника</a><span class='minor'> $ku[hydropinics_type]% на <span>".time_left($ku['hydropinics_time']-$time)."</span></span></li>";
include_once 'inc/foot.php';
?>
