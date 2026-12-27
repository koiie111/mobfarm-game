<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/cultivator.png" alt="" class="portrait">
<span class="epic">Культиватор</span>
- трактор с прикрепленными активными ножами для
рыхления земли перед посевом.
Потомок Плуга в 10 поколении.
Облегчает труд фермера - одним кликом вспашет
все грядки.
Активизируется перед каждым посевом.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Опыт за вспахивание:
Каждый уровень Культиватора увеличивает опыт за вспахивание на (80 + 40 * уровень культиватора) %.
Таким образом, использование Культиватора 20-го уровня увеличит опыт за вспахивание на 880%.
Опыт за посев и удобрение:
Каждый уровень Культиватора увеличивает опыт за посев и удобрение на 5 * (4 + 2 * уровень культиватора).
Таким образом, использование Культиватора 20 уровня увеличит опыт за посев и удобрение на 220.
</div>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['cultivator']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=cultivator&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[cultivator]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=cultivator&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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