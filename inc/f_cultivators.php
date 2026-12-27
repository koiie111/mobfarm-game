<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/riboulovitel.png" alt="" class="portrait">
<span class="epic">Очиститель прудов</span>
Облегчает труд фермера - одним кликом очистит все пруды.
Активизируется перед каждым запуском рыбы.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Очиститель увеличивает опыт за очистку прудов. На уровнях 1–6 прибавка составляет 20% за уровень; на уровнях 7–12 — соответственно 160%, 200%, 260%, 340%, 440% и 560%.
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['cultivator_f']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=f_cultivator&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[cultivator_f]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=f_cultivator&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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