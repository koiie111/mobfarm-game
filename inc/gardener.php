<?php
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
if (!isset($time)) return;
require_once 'inc/lib/gardener_management.php';
if (isset($_GET['fire'])) {
    csrf_check();
    $worker=$_GET['worker'] ?? null;
    $until=$_GET['until'] ?? null;
    if (is_string($worker) && is_string($until)) {
        $worker=filter_var($worker,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>3]]);
        $until=filter_var($until,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    }
    if (is_int($worker) && is_int($until)) {
        $dismissed=gardener_dismiss((int)$ku['id'],$worker,$until);
        $_SESSION['msg']=$dismissed ? 'Садовник уволен без возврата оплаты.' : 'Садовник уже изменился. Обновите страницу.';
    }
    header('Location:?shop=gardener');
    exit;
}
?>
<div class="body"><div class='eventfarm'><h1>Садовники</h1></div></div>
<?php 
$id=intval($_GET['id'] ?? 0);
if($id==1)echo'
<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/gardeners/malchan.png"
alt="" class="portrait">
<span class="epic">Молчан</span> - любитель. Немногословен, пунктуален, характер мягкий, не женат.
        За символическую плату польёт ваши грядки.
    
<div class="epic"><b>Важно!</b></div> Работает, только когда вы в игре.
</div>
<h3>Обязанности</h3>
<div>
        - полить грядки
        </div>
';
$id=intval($_GET['id'] ?? 0);
if($id==2)echo'
<div class="content block">
<div class="content">
<div>
<img width="48" height="48" src="images/gardeners/kozemir.png"
alt="" class="portrait">
<span class="epic">Казимир</span> - умелец. Трудолюбив, шустёр, проворен, характер
бойкий, планирует обзавестись семьей.
</div>
<h3>Обязанности</h3>
- полить грядки<br>
- собрать урожай<br>
- вскопать землю<br>
- посадить выбранное вами растение<br>
<div class="epic"><b>Важно!</b></div> Работает, только когда вы в игре.
</div>';
$id=intval($_GET['id'] ?? 0);
if($id==3)echo'
<div class="content">
<div class="content block">
<div>


<img width="48" height="48" src="images/gardeners/gardener3.png"
alt="" class="portrait">
<span class="epic">Ярило</span>
 - профессионал (имеет диплом государственного
образца). Обладает исключительными знаниями в агрономии и почвоведении. Заговаривает погоду. Управляет лунным циклом.
Солидный, основательный, бережливый. Характер настойчивый. Женат. В
приступах трудолюбия поглощает время окружающих - невозможно глаз
отвести.
</div>
<h3>Обязанности</h3>
- полить грядки<br>
- собрать урожай<br>
- вскопать землю<br>
- посадить выбранное вами растение<br>
- внести выбранное вами удобрение
<div class="epic"><b>Важно!</b></div> Работает, только когда вы в игре.
';
if(!empty($ku['gardener'])){
if($ku['gardener']==1)$name='Молчан';
if($ku['gardener']==2)$name='Казимир';
if($ku['gardener']==3)$name='Ярило';
echo '<h3>Мой садовник</h3>
<div>
<img width="16" height="16" src="images/icons/gardener'.$ku['gardener'].'.png" alt="o"/>
<span>У вас уже есть садовник </span><a class="" href="?shop=gardener&id='.$ku['gardener'].'"><span>'.$name.'</span></a>
<span class="minor">на <span>'.time_left($ku['garden_time']-time()).'</span></span>
</div>';
echo '<div><a href="?shop=gardener&id='.(int)$ku['gardener'].'&fire=1&worker='.(int)$ku['gardener'].'&until='.(int)$ku['garden_time'].csrf_q().'">Уволить садовника</a> (без возврата оплаты)</div>';
foreach (gardener_blocked_actions((int)$ku['id'],$time) as $action=>$missing) echo '<div class="feedback">'.hsc($action).': не хватает '.hsc($missing).' монет</div>';
}



$id=intval($_GET['id'] ?? 0);
if($id==1)echo'<h3>Нанять садовника <span>Молчана</span> на</h3>
<ul class="minor">


<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=1">3 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">6</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=2">6 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">10</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=3">12 часов</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">14</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=4">24 часа</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">20</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=5">двое суток</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">34</span></span></span>)
</li>
<li>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=1&tim=6">трое суток</a>
(цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">44</span></span></span>)
</li>';
$id=intval($_GET['id'] ?? 0);
if($id==2)echo'<h3>Нанять садовника <span>Казимира</span> на</h3>
<ul class="minor">
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=2&tim=1">3 часа</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">14</span></span></span>)
<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=2&tim=2">6 часов</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">22</span></span></span>)
<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=2&tim=3">12 часов</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">30</span></span></span>)<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=2&tim=4">24 часа</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">38</span></span></span>)<br>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=2&tim=5">двое суток</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">64</span></span></span>)<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=2&tim=6">трое суток</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">84</span></span></span>)<br>';

if($id==3)echo '<h3>Нанять садовника <span>Ярило</span> на</h3>
<ul class="minor">
<img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=3&tim=1">3 часа</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">62</span></span></span>)
<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=3&tim=2">6 часов</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">108</span></span></span>)
<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=3&tim=3">12 часов</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">140</span></span></span>)<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/>
<a href="?shop=gardener&sell=3&tim=4">24 часа</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">192</span></span></span>)<br>
<img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=3&tim=5">двое суток</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">296</span></span></span>)<br><img width="16" height="16" src="images/icons/tick.png" alt="o"/> <a href="?shop=gardener&sell=3&tim=6">трое суток</a> (цена: <span><span class="nobr"><img width="16" height="16" src="images/icons/ruby.png" alt="o"/> <span class="title">392</span></span></span>)<br>';
?>
</ul>

<div class="pt">
<img width="16" height="16" src="images/icons/cart.png" alt="o"/>
<a href="?shop">В магазин</a>

