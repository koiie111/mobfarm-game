<div class="content">
<div class="content block">
<div>
<span class="epic">Инкубатор</span>
 - система автоматического разведения рыб, одним кликом зарыбляет пруды. Активизируется, когда есть свободные пруды.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Инкубатор снижает цену запуска рыбы на 5% за уровень до 10-го; на 11-м и 12-м уровнях скидка составляет 50%. Также он увеличивает опыт за запуск: на уровнях 1–6 прибавка составляет 10% за уровень, на уровнях 7–12 — соответственно 80%, 100%, 130%, 170%, 220% и 280%.
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['seeder_f']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=f_seeder&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[seeder_f]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=f_seeder&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
class='title'>$lr</span></span>)</span>";
}
?>
</div>
<div class="pt">
<img width="16" height="16" src="images/icons/cart.png" alt="o">
<a href="?shop">В магазин</a>
</div>
<?php 
include_once 'inc/foot.php';
?>