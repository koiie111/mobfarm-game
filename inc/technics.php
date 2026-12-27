<?php 
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
echo '<div
class="content"><div class="content block">';
echo "<div><h3>Техника <span class='nick".($ku['status']==1?"Supporter":null)."".($ku['status']==2?"Moderator":null)."".($ku['status']==3?"Admin":null)."'>".hsc($ku['nick'])."</span> <span class='title'>(<span>$ku[tehnika]</span>)</span></h3>";
echo "<ul>";
if($ku['flowerbed']>0)echo "<li><img width='16' height='16' src='images/icons/flowerbed.png' alt='o'> <a class='epic' href='?shop=flowerbed'>Клумба</a> <span class='minor'>(<span>$ku[flowerbed]</span>)</span></li>";
if($ku['cultivator']>0)echo "<li><img width='16' height='16' src='images/icons/dig.png' alt='o'> <a class='epic' href='?shop=cultivator'>Культиватор</a> <span class='minor'>(<span>$ku[cultivator]</span>)</span></li>";
if($ku['cultivator2']>0)echo "<li><img width='16' height='16' src='images/icons/autoplug.png' alt='o'> <a class='epic' href='?shop=cultivator2'>Пылесос</a> <span class='minor'>(<span>$ku[cultivator2]</span>)</span></li>";
if($ku['irregate']>0)echo "<li><img width='16' height='16' src='images/icons/water.png' alt='o'> <a class='epic' href='?shop=irregate'>Ороситель</a> <span class='minor'>(<span>$ku[irregate]</span>)</span></li>";
if($ku['seeder']>0)echo "<li><img width='16' height='16' src='images/icons/seat.png' alt='o'> <a class='epic' href='?shop=seeder'>Сеялка</a>
<span class='minor'>(<span>$ku[seeder]</span>)</span></li>";
if($ku['seeder2']>0)echo "<li><img width='16' height='16' src='images/icons/seylka.png' alt='o'> <a class='epic' href='?shop=seeder2'>Поставилка</a> <span class='minor'>(<span>$ku[seeder2]</span>)</span></li>";
if($ku['harvester']>0)echo "<li><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a class='epic' href='?shop=harvester'>Комбайн</a> <span class='minor'>(<span>$ku[harvester]</span>)</span></li>";
if($ku['harvester2']>0)echo "<li><img width='16' height='16' src='images/icons/konveer.png' alt='o'> <a class='epic' href='?shop=harvester2'>Комбайн Дон</a> <span class='minor'>(<span>$ku[harvester2]</span>)</span></li>";
if($ku['catchfish']>0)echo "<li><img width='16' height='16' src='images/icons/riboulovitel.png' alt='o'> <a class='epic' href='?shop=catchfish'>Рыбоуловитель</a> <span class='minor'>(<span>$ku[catchfish]</span>)</span></li>";
if($ku['sponder']>0)echo "<li><img width='16' height='16' src='images/icons/prudfilter.png' alt='o'> <a class='epic' href='?shop=sponder'>Пруд фильтр</a> <span class='minor'>(<span>$ku[sponder]</span>)</span></li>";
if($ku['soiler']>0)echo "<li><img width='16' height='16' src='images/icons/soil.png' alt='o'> <a class='epic' href='?shop=soiler'>Удобритель</a> <span class='minor'>(<span>$ku[soiler]</span>)</span></li>";
if($ku['conveyor']>0)echo "<li><img width='16' height='16' src='images/icons/harvest.png' alt='o'> <a class='epic' href='?shop=conveyor'>Конвейер</a> <span class='minor'>(<span>$ku[conveyor]</span>)</span></li>";
if($ku['fooder']>0)echo "<li><img width='16' height='16' src='images/icons/plate.png' alt='o'> <a class='epic' href='?shop=fooder'>Кормушка</a> <span class='minor'>(<span>$ku[fooder]</span>)</span></li>";
if($ku['fooder2']>0)echo "<li><img width='16' height='16' src='images/fooder2.png' alt='o'> <a class='epic' href='?shop=fooder2'>Удобрыныч</a> <span class='minor'>(<span>$ku[fooder2]</span>)</span></li>";
if($ku['conveyor2']>0)echo "<li><img width='16' height='16' src='images/conv2.png' alt='o'> <a class='epic' href='?shop=conveyor2'>Трейлер</a> <span class='minor'>(<span>$ku[conveyor2]</span>)</span></li>";
if($ku['hydropinics_time']>$time)echo "<li><img width='16' height='16' src='images/icons/hydropinics.png' alt='o'> <a class='epic' href='?shop=hydropinics'>Гидропоника</a><span class='minor'> $ku[hydropinics_type]% на <span>".time_left($ku['hydropinics_time']-$time)."</span></span></li>";
if($ku['scarecrow_time']>$time)echo "<li><img width='16' height='16' src='images/icons/scarecrow.png' alt='o'> <a class='epic' href='?shop=scarecrow'>Пугало</a><span class='minor'> на <span>".time_left($ku['scarecrow_time']-$time)."</span></span></li>";
if($ku['vetriak_time']>$time)echo "<li><img width='16' height='16' src='images/icons/vetriak.png' alt='o'> <a class='epic' href='?shop=vetriak'>Ветряк</a><span class='minor'> на <span>".time_left($ku['vetriak_time']-$time)."</span></span></li>";
if($ku['dog_time']>$time)echo "<li><img width='16' height='16' src='images/icons/dog.png' alt='o'> <span class='epic'>Собака</span><span class='minor'> на <span>".time_left($ku['dog_time']-$time)."</span></span></li>";
if($ku['time_shmel']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli1n.png'> <a class='epic' href='?shop=helicopter&1'>Шмель</a><span class='minor'> на <span>".time_left($ku['time_shmel']-$time)."</span></span></li>";
if($ku['time_yastreb']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli2n.png'> <a class='epic' href='?shop=helicopter&2'>Ястреб</a><span class='minor'> на <span>".time_left($ku['time_yastreb']-$time)."</span></span></li>";
if($ku['time_drakon']>$time)echo "<li><img width='16' height='16' alt='o' src='images/icons/heli3n.png'> <a class='epic' href='?shop=helicopter&3'>Дракон</a><span class='minor'> на <span>".time_left($ku['time_drakon']-$time)."</span></span></li>";
echo "</ul>";
include_once 'inc/foot.php';
?>