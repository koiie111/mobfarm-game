<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/riboulovitel.png"
alt="" class="portrait">
<span class="epic">Аэратор</span>
Облегчает труд фермера - одним кликом наполнит все пруды воздухом.
Активизируется через 2 минуты после запуска рыбы и
каждые 30 минут <span class="minor">(зависит от
уровня)</span> во время выращивания рыбы.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div>
<div class="title">
Опыт и время до вылова:
</div>
<li>
Каждый уровень Аэратора (с 1 по 6) увеличивает
опыт за аэрацию на 10% и сокращает
время
до роста на 1 минуту.
</li>
<ul>
<li>Эффект Аэратора 7 уровня +20%, 2 минуты</li>
<li>8 уровня +20%, 2 минуты</li>
<li>9 уровня +30%, 3 минуты</li>
<li>10 уровня +40%, 4 минуты</li>
<li>11 уровня +50%, 5 минут</li>
<li>12 уровня +60%, 6 минут</li>
<li>Таким образом, использование Аэратора 12
уровня позволит увеличить
опыт за аэрацию на 280% и сократит время
роста на 28 минут.</li>
</ul>
<div class="pt title">
Время до следующей аэрации:
</div>
<ul>
<li>Каждый уровень Аэратора (с 1 по 4) сокращает
время до следующей аэрации на 1 минуту.</li>
<li>5 уровень на 6 минут</li>
<li>6 уровень на 8 минут</li>
<li>7 уровень на 10 минут</li>
<li>8 уровень на 13 минут</li>
<li>9 уровень на 18 минут</li>
<li>10 уровень на 25 минут</li>
<li>11 уровень на 26 минут</li>
<li>12 уровень на 27 минут</li>
<li>Таким образом, использование <span
class="title">Аэратора 12 уровня</span> позволит аэрировать пруды <span class="title">каждые 3
минуты</span>!</li>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['irregate_f']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=f_irregate&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[irregate_f]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=f_irregate&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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