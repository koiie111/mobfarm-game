<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/autoplug.png" alt="" class="portrait">
<span class="epic">Пылесос</span>
- сломанный пылесос с прикрепленными чистыми тряпочками для
протирания полок в погребе перед посадкой.
Потомок ржавого Пылесоса в 12 поколении.
Облегчает труд фермера - одним кликом протирает
все полки.
Активизируется перед каждой посадкой.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Пылесоса (с 1 по 6)
увеличивает опыт за протирание
полки на 20%.
</div>
<ul>
<li>Эффект Пылесоса 7 уровня +40%</li>
<li>8 уровня +40%</li>
<li>9 уровня +60%</li>
<li>10 уровня +80%</li>
<li>11 уровня +100%</li>
<li>12 уровня +120%</li>
<li>Таким образом, использование Пылесоса 12
уровня увеличит опыт за протирание на 560%.</li>
</ul>
<div class="title pt">
Каждый уровень Пылесоса увеличивает
получаемый опыт за посадку и сбор урожая на 5,
а на последних уровнях больше, по аналогии с
опытом, получаемым за протирания.
Например 12 уровень дает 140 к опыту.
Соответствующая техника и Гидропоника
увеличивают этот эффект.
</div>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['cultivator2']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=cultivator2&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[cultivator2]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=cultivator2&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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