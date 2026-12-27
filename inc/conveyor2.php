<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/conv2.png"
alt="" class="portrait">
<span class="epic">Трейлер</span>
- система для быстрой транспортировки урожая.
Облегчает труд фермера - позволяет получить
прибыль со всех деревьев одним действием.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Трейлера (с 1 по 6) увеличивает
доход от деревьев на 20%.
</div>
<ul>
<li>Эффект Трейлера 7 уровня +40%</li>
<li>8 уровня +40%</li>
<li>9 уровня +60%</li>
<li>10 уровня +80%</li>
<li>11 уровня +100%</li>
<li>12 уровня +120%</li>
<li>Таким образом, использование Трейлера 12
уровня позволит увеличить доход от деревьев на
560%.</li>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['conveyor2']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=conveyor2&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[conveyor2]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=conveyor2&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
class='title'>$lr</span></span>)</span>";
}
?>
</div>
<div class="pt">
<img width="16" height="16" src="images/icons/cart.png" alt="o">
<a href="?shop">В магазин</a>
</div>
</div>
<?php 
include_once 'inc/foot.php';
?>
