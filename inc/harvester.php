<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/harvester.png" alt="" class="portrait">
<span class="epic">Комбайн</span>
- самоходная машина для скашивания и подбора
урожая.
Облегчает труд фермера - одним кликом собирает
урожай со всех грядок.
Активизируется, как только созрел урожай.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Комбайна увеличивает урожай с грядок на (40 + 20 * уровень комбайна)%.
Таким образом, использование Комбайна 20-го уровня увеличит урожай на 440%.
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['harvester']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=harvester&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[harvester]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=harvester&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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