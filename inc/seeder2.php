<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/seylka.png"
alt="" class="portrait">
<span class="epic">Поставилка</span>
- машина для посева семян гнездовым методом.
Облегчает труд фермера - одним кликом засевает
все полки в погребе.
Использовать только при посеве одного вида семян
на все полки.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Поставилки (с 1 по 6) увеличивает опыт
получаемый за посев на 10% и дает скидку 5% на
семена.
</div>
<ul>
<li>Эффект Поставилки 7 уровня +20%</li>
<li>8 уровня +20%</li>
<li>9 уровня +30%</li>
<li>10 уровня +40%</li>
<li>11 уровня +50%</li>
<li>12 уровня +60%</li>
<li>Таким образом, использование Поставилки 12 уровня
увеличит опыт за посев на 280%
и сократит стоимость семян на 50%.</li>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['seeder2']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=seeder2&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[seeder2]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=seeder2&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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