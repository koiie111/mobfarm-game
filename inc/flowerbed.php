<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/flowerbed.png" alt="" class="portrait">
<span class="epic">Клумба</span>
- увеличивает количество рубинов, доступных для
обмена.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Клумбы (с 1 по 6) увеличивает
количество рубинов,
доступных для <a href="?converter">обмена</a> на
1.
</div>
<ul>
<li>Эффект Клумбы 7 уровня +2 рубина</li>
<li>8 уровня +2 рубина</li>
<li>9 уровня +3 рубина</li>
<li>10 уровня +4 рубина</li>
<li>11 уровня +5 рубинов при обмене и +25% при
покупке рубинов</li>
<li>20 уровня +6 рубинов при обмене и +50% при
покупке рубинов</li>
<li>Таким образом, использование Клумбы 20 уровня
позволит ежедневно обменивать 100 рубинов
</li>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['flowerbed']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=flowerbed&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[flowerbed]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=flowerbed&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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