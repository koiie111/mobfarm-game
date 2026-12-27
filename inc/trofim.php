<div class='event'><h1>Работник Трофим</h1></div></div>
<?php 
echo'
<div class="content">
<div class="content block">
<img width="48" height="48" src="images/gardeners/fisherman.png" alt="" class="portrait" />
<div class="epic">Трофим</div>
<div>
Трофим — рыбовод высшей категории. Своё дело он довёл до совершенства. Наблюдателен, внимателен, вынослив. Умеет правильно распределить корм, отобрать лучших мальков для зарыбления прудов, выловить товарную рыбу. Заботится об экологии прудов, улучшении и увеличении рыбных запасов в водоёмах.
</div>
</div>
<div style="clear:both;"></div>
';
if(!empty($ku['trofim'])){
if($ku['trofim']==1)$nameys='Трофим';
echo '<div class="content block">
<h3>Мой работник</h3>
<img width="16" height="16" src="images/gardeners/fisherman.png" alt="o"/>
<span>У вас уже есть работник </span><a class="" href="?shop=trofim&id='.(int)$ku['trofim'].'"><span>Трофим</span></a>
<span class="minor">на <span>'.time_left($ku['trofim_time']-$time).'</span></span>
';
}
echo '<h3>Нанять <span>Трофима</span> на</h3>
<ul class="minor">
<li>

<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=1">3 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">14</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=2">6 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">26</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=3">12 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">50</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=4">24 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">76</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=5">двое суток</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">128</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=trofim&sell=1&tim=6">трое суток</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">166</span></span></span>)
</li>';

?>
</ul>
<li class="pt">
<div class="pt">
<img width="16" height="16" src="images/icons/cart.png" alt="o"/>
<a href="?shop">В магазин</a>
</div>
</li>
</div><?php  include_once 'inc/foot.php'; ?>
