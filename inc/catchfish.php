<title>Рыбоуловитель</title>
<div class="event"><h1>Рыбоуловитель</h1></div>
<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/riboulovitel.png" alt="" class="portrait">
Рыбоуловитель помогает выловить выращенную рыбу. Встроенная кормушка облегчает подачу корма.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
С каждым уровнем рыбоуловителя вы получаете больше мальков и опыта за кормление рыбы.
Эффект Рыбоуловителя 7
уровня +10%
8 уровня +20%
9 уровня +30%
10 уровня +40%
11 уровня +50%
12 уровня +60%
Таким образом, использование
Рыбоуловителя 12 уровня
увеличит опыт и прирост на
210%.
</div>
<ul>
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['catchfish']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=catchfish&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[catchfish]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=catchfish&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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