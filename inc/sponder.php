<title>Комбайн (Дон)</title>
<div class="event"><h1>Пруд фильтр</h1></div>
<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/prudfilter.png" alt="" class="portrait">
Пруд фильтр - выводит из воды загрязнения, мусор, не позволяя им скапливаться в пруду и отравлять обитателей водоема. Фермер одним кликом может очистить сразу все водоемы.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Пруд фильтра увеличивает опыт, получаемый за очистку воды и ускоряет созревание урожая. 
 Пруд Фильтр 10 уровня увеличит опыт за очистку на 200% и ускорит рост мальков на 5 минут, а чистить воду можно будет каждые 5 минут!
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['sponder']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=sponder&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[sponder]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=sponder&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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