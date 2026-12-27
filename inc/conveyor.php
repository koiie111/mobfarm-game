<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/conv.png"
alt="" class="portrait">
<span class="epic">Конвейер</span>
- система для быстрой транспортировки.
Облегчает труд фермера - позволяет получить
прибыль со всех загонов одним действием.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Конвейера увеличивает доход от животных на (80 + 40 * уровень конвейера)%.
Таким образом, использование Конвейера 20-го уровня позволит увеличить доход от животных на 880%
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['conveyor']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=conveyor&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[conveyor]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=conveyor&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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