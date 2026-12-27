<?php
 echo "<div class='event'><h1>Работники ".hsc($au['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
if(isset($ank) && (int)$ank['garden_time']>$time)echo"<li><img width='16' height='16' alt='' src='images/icons/gardener".$ank['gardener'].".png'> <a class='epic' href='?shop=gardener&id=".$ank['gardener']."'>Садовник ".([1=>'Молчан',2=>'Казимир',3=>'Ярило'][(int)$ank['gardener']] ?? '')."</a><span class='minor'> на <span>".time_left($ank['garden_time']-$time)."</span></span></li>";
echo "</div>";
include_once 'inc/foot.php';
?>