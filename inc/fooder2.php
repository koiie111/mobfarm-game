<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/fooder2.png" alt="" class="portrait">
<span class="epic">Удобритель деревьев</span>
- система автоматического удобрения деревьев.
Облегчает труд фермера - одним кликом удобряет
все деревья.
Включается, когда есть неудобренные деревья.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Удобрителя (с 1 по 6) увеличивает
опыт за удобрение деревьев на 10%.
</div>
<ul>
<li>Эффект Удобрителя 7 уровня +20%</li>
<li>8 уровня +20%</li>
<li>9 уровня +30%</li>
<li>10 уровня +40%</li>
<li>11 уровня +50%</li>
<li>12 уровня +60%</li>
<li>Таким образом, использование Удобрителя 12
уровня позволит увеличить опыт за удобрение деревьев на
280%.</li>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['fooder2']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=fooder2&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[fooder2]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=fooder2&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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
