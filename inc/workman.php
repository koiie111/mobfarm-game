<div class="body"><div class='event'><h1>Работница Марфа</h1></div></div>
<?php

// Автор: Stas Oprea
// Spaces - Lenin863
// Если мод попала в вашие руки незаконно, т.е. не из моих рук, просьба сдаться, я же всёравно вас найду!
// Мод запрещено использовать как объек заработка денег!
// Имейте совесть и уважение!
echo'
<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/gardeners/stableman.png" alt="" class="portrait"/>
<div class="epic">Марфа</div>
<div>
Марфа ухаживает за животными. Она готовит корм, следит за тем, чтобы животные вовремя ели и пили, и продаёт готовую продукцию.
</div>
</div>
<div style="clear:both;"></div>
<h3>Обязанности</h3>
<ul>
<li>Кормить животных</li>
<li>Продавать продукцию</li>
</ul>';
if (!empty($ku['workman']) && (int)($ku['workman_time'] ?? 0) > time()) {
echo '
<h3>Моя работница</h3>
<img width="16" height="16" src="images/gardeners/stableman.png" alt="o"/>
<span>У вас уже есть работница </span><a class="" href="?shop=workman&id='.(int)$ku['workman'].'"><span>Марфа</span></a>
<span class="minor">на <span>'.time_left($ku['workman_time']-time()).'</span></span>
';
}
echo '<h3>Нанять <span>Марфу</span> на</h3>
<ul class="minor">
<li>

<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=1">3 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">14</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=2">6 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">26</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=3">12 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">50</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=4">24 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">76</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=5">двое суток</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">128</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=workman&sell=1&tim=6">трое суток</a>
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
</div>