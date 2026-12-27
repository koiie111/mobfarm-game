<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/fooder.png" alt="" class="portrait">
<span class="epic">Кормушка</span>
- система автоматического кормления домашних
животных.
Облегчает труд фермера - одним кликом кормит
всех животных.
Включается, когда есть голодные животные.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Кормушки увеличивает опыт за кормление животных на (40 + 20 * уровень кормушки) %.
Таким образом, использование Кормушки 20-го уровня позволит увеличить опыт за кормление на 440%.
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['fooder']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=fooder&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[fooder]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=fooder&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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