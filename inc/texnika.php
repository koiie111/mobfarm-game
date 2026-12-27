<?php 
echo "<div class='content block'>";

if($ank['flowerbed']>0)echo "<li><img width='16' height='16' src='images/icons/flowerbed.png' alt='o'> <a class='epic' href='?shop=flowerbed'>Клумба</a> <span class='minor'>(<span>$ank[flowerbed]</span>)</span></li>";
if($ank['cultivator']>0)echo "<li><img width='16' height='16' src='images/icons/dig.png' alt='o'> <a class='epic' href='?shop=cultivator'>Культиватор</a> <span class='minor'>(<span>$ank[cultivator]</span>)</span></li>";
if($ank['seeder']>0)echo "<li><img width='16' height='16' src='images/icons/seat.png' alt='o'> <a class='epic' href='?shop=seeder'>Сеялка</a> <span class='minor'>(<span>$ank[seeder]</span>)</span></li>";
if($ank['harvester']>0)echo "<li><img width='16' height='16' src='images/icons/combine.png' alt='o'> <a class='epic' href='?shop=harvester'>Комбайн</a> <span class='minor'>(<span>$ank[harvester]</span>)</span></li>";
if($ank['irregate']>0)echo "<li><img width='16' height='16' src='images/icons/orositel.png' alt='o'> <a class='epic' href='?shop=irregate'>Ороситель</a> <span class='minor'>(<span>$ank[irregate]</span>)</span></li>";
if($ank['soiler']>0)echo "<li><img width='16' height='16' src='images/icons/soil.png' alt='o'> <a class='epic' href='?shop=soiler'>Удобритель</a> <span class='minor'>(<span>$ank[soiler]</span>)</span></li>";
if($ank['conveyor']>0)echo "<li><img width='16' height='16' src='images/icons/conveyor.png' alt='o'> <a class='epic' href='?shop=conveyor'>Конвейер</a> <span class='minor'>(<span>$ank[conveyor]</span>)</span></li>";
if($ank['fooder']>0)echo "<li><img width='16' height='16' src='images/icons/plate.png' alt='o'> <a class='epic' href='?shop=fooder'>Кормушка</a> <span class='minor'>(<span>$ank[fooder]</span>)</span></li>";
if($ank['soiler_f']>0)echo "<li><img width='16' height='16' src='images/fish/fishfooder.png' alt='o'> <a class='epic' href='?shop=f_soiler'>Автокормушка</a> <span class='minor'>(<span>$ank[soiler_f]</span>)</span></li>";
if($ank['harvester_f']>0)echo "<li><img width='16' height='16' src='images/fish/avtopogruz.png' alt='o'> <a class='epic' href='?shop=f_harvester'>Автопогрузчик</a> <span class='minor'>(<span>$ank[harvester_f]</span>)</span></li>";
if($ank['seeder_f']>0)echo "<li><img width='16' height='16' src='images/fish/fish.png' alt='o'> <a class='epic' href='?shop=f_seeder'>Инкубатор</a> <span class='minor'>(<span>$ank[seeder_f]</span>)</span></li>";
if($ank['cultivator_f']>0)echo "<li><img width='16' height='16' src='images/fish/fish.png' alt='o'> <a class='epic' href='?shop=f_cultivator'>Очиститель</a> <span class='minor'>(<span>$ank[cultivator_f]</span>)</span></li>";
if($ank['irregate_f']>0)echo "<li><img width='16' height='16' src='images/fish/fish.png' alt='o'> <a class='epic' href='?shop=f_irregate'>Аэратор</a> <span class='minor'>(<span>$ank[irregate_f]</span>)</span></li>";
if($ank['cultivator2']>0)echo "<li><img width='16' height='16' src='images/icons/clear.png' alt='o'> <a class='epic' href='?shop=cultivator2'>Пылесос</a> <span class='minor'>(<span>$ank[cultivator2]</span>)</span></li>";
if($ank['seeder2']>0)echo "<li><img width='16' height='16' src='images/icons/recipes.png' alt='o'> <a class='epic' href='?shop=seeder2'>Поставилка</a> <span class='minor'>(<span>$ank[seeder2]</span>)</span></li>";
if($ank['harvester2']>0)echo "<li><img width='16' height='16' src='images/icons/combine.png' alt='o'> <a class='epic' href='?shop=harvester2'>Комбайн Дон</a> <span class='minor'>(<span>$ank[harvester2]</span>)</span></li>";
if($ank['fooder2']>0)echo "<li><img width='16' height='16' src='images/fooder2.png' alt='o'> <a class='epic' href='?shop=fooder2'>Удобрыныч</a> <span class='minor'>(<span>$ank[fooder2]</span>)</span></li>";
if($ank['conveyor2']>0)echo "<li><img width='16' height='16' src='images/conv2.png' alt='o'> <a class='epic' href='?shop=conveyor2'>Трейлер</a> <span class='minor'>(<span>$ank[conveyor2]</span>)</span></li>";



echo "</div>";

include_once 'inc/foot.php';
?>