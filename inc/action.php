<?php
require_once __DIR__ . '/lib/plant_availability.php';
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
if (!isset($gos) || !is_array($gos) || !isset($gos['id'],$gos['id_plant'],$gos['time'],$gos['type'])) { http_response_code(404); return; }
require_once 'inc/lib/action_token.php';
$plant = db_row('SELECT id, name, level, cena, time, time_soil, money, rating, `count` FROM kolhoz_plant WHERE id = ?', [$gos['id_plant']]);
?><div class="event"><h1>Госзаказ</h1></div>
<div class="content">
<div class="content block">
<?php if ($plant === null): ?>
Неизвестное растение. Участие пока недоступно.
<?php else: ?>
Стране <span>нужны <?= hsc($plant['name']) ?></span>! Поможем?
<?php endif; ?>
<span>
<?php
if($gos['type']=='rating')echo "Опыт за посев увеличен вдвое!";
else echo "Урожай увеличен вдвое!";
?>
</span>
<br>
Итоги будут подведены: <span>
<?php
echo vremja($gos['time']);
?>
</span>
<?php if ($plant !== null): ?>
<li class='pt'>
<?php
echo "<img width='48' height='48' src='images/plants/$plant[id].png' alt='o' class='portrait'>";
echo "<div class='small'>";
echo "<span>".hsc($plant['name'])."</span>

<span class='title'>
<span class='minor'>, ".($ku['level']>=$plant['level']?"цена: </span><span><img width='16' height='16' src='images/icons/money.png' alt='o'><span class='title'>$plant[cena]</span></span>":"доступно с $plant[level] уровня</span>")."</div><div class='small minor'> Время созревания:

<span class='title'>".time_left($plant['time'])."</span>, Время до удобрения: <span class='title'>".time_left($plant['time_soil'])."</span><br>Доход: <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>$plant[money]</span>, Опыт: <img width='16' height='16' src='images/icons/experience.png' alt='o'> <span>$plant[rating]</span>, Урожай: <span>$plant[count]</span> <span>шт.</span></div></li>";
?>

<?php endif; ?>
<li class='pt'>
<div>
<img width="16" height="16" src="images/icons/rating.png" alt="o"> <a href="?collectives&rating_gos">Передовые колхозы</a>
</div>
<div>
<img width="16" height="16" src="images/icons/trophy.png" alt="o"> <a href="?goshistory">Завершенные госзаказы</a>
</div>
<?php if ($plant !== null && farm_can_plant((int)$plant['id'])): ?>
<div><img width="16" height="16" src="images/icons/seat.png" alt="o"> <a href="?myfarm&gos=<?php echo (int)$gos['id']; echo csrf_q(); ?>&once=<?php echo action_token_issue((int)$ku['id'], 'farm_gos:'.(int)$gos['id']); ?>">Принять
участие</a></div>
<?php endif; ?>
<div>
</div>
</div>
<?php  include_once 'inc/foot.php'; ?>