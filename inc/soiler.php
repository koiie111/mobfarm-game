<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/soiler.png"
alt="" class="portrait">
<span class="epic">Удобритель</span>
- машина для улучшения плодородия почвы.
Незаменимый помощник любого агронома - одним
кликом доставит порцию удобрения к каждой
грядке.
Активируется в разное время в зависимости от
уровня посаженного растения.
Использовать только если требуется удобрить все
грядки одним видом удобрения.
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
<div>
Каждый уровень Удобрителя увеличивает опыт за удобрение на (40 + 20 * уровень удобрителя) % и сокращает время до урожая на (40 + 20 * уровень удобрителя) % от действия удобрения.
Таким образом, использование Удобрителя 20-го уровня сократит время созревания урожая на 440% от эффекта удобрения и увеличит получаемый опыт на 440%.
</ul>
</div>
</div>
<div style="clear:both;"></div>
<div class="pt">
<?php 
if($ku['soiler']==0)
{
echo "<span><img width='16' height='16' src='images/icons/tick.png' alt='o'> <a href='?shop=soiler&level'><span>Купить</span></a> (<span>цена</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$lr</span></span>)</span>";
}
else
{
echo "Текущий уровень: <span class='title'>$ku[soiler]</span> /<span>12</span><br/>";
if($lkn<12)echo "</div><div><a href='?shop=soiler&level'>Повысить уровень</a> <span class='minor'>(цена <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span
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