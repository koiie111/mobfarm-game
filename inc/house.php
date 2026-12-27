<?php
if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once 'inc/lib/house_economy.php';
echo '<div class="content">
<div class="block">';
if($ku['level']<45)
{
echo "Строительство доступно с 45-го уровня.";
} else {

$rubycena=(int)$ku['house']*10+100;
$nail=(int)$ku['house']*100;
$board=$nail;
if(isset($_GET['level']) && $ku['house']<20)
{
if($_GET['level']=='ok')
{
csrf_check();

if (house_upgrade((int)$ku['id'], (int)$ku['house'])) {
    $_SESSION['msg']='Уровень увеличен.';
    header("Location:?house"); exit;
} else {
    $_SESSION['err']='Не хватает стройматериалов.';
    header("Location:?house"); exit;
}
} else {
  echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?<br>Цена: ';
  $costs=house_costs((int)$ku['house']) ?? [];
  foreach ($costs as $material=>$amount) echo '<img width="16" height="16" src="images/icons/'.$material.'.png" alt="o"> '.$amount.' ';
  echo '</span></li><li class="pt"><img width="16" height="16" src="images/icons/tick.png" alt="o"> <a href="?house&level=ok'.csrf_q().'">Да, подтверждаю</a></li><li><a href="?house">Нет, отказываюсь</a></li></ul></div>';

}
include_once 'inc/foot.php';
}
if(isset($_SESSION['err']))
{
err_game($_SESSION['err']);
unset($_SESSION['err']);
}
echo "<div class='event'><h1>Дом</h1></div>";
  if($ku['house']>0){
  echo '<div>
Дом '.($ku['house']).'-го уровня<span class="minor"> (опыт +'.((int)$ku['house']*50).'%)</span> </div>';
  echo'<img width="125" height="74" alt="Дом" title="Дом" src="images/houses/'.$ku['house'].'.jpg">';
  }
if($ku['house']<6)
{
$level = (int)$ku['house'];
echo '<div class="ptm">Для постройки дома '.($level + 1).'-го уровня нужны следующие материалы.</div>';
$names = ['nail'=>'Гвозди', 'board'=>'Доски', 'brick'=>'Кирпичи', 'voilok'=>'Войлок'];
$materials = house_costs($level) ?? [];
$ready = $materials !== [];
foreach ($materials as $material => $quantity) {
    if ($ku[$material] < $quantity) $ready = false;
    echo '<div class="ptm"><img width="16" height="16" src="images/icons/'.$material.'.png" alt=""> '
        .$names[$material].' — <span class="title">'.$quantity.'</span> '
        .'<span class="minor">(у вас <span class="title">'.hsc($ku[$material]).'</span>)</span></div>';
}
if ($ready) {
    echo '<div><a href="?house&level=ok'.csrf_q().'">'.($level === 0 ? 'Построить дом' : 'Улучшить дом').'</a></div>';
}
echo '<div class="minor">Гвозди и доски можно найти на грядках, кирпичи — на арене, а войлок — в загонах.</div>
<div style="clear:both;"></div>';
}

}
echo '</div></div>';
include_once 'inc/foot.php';
?>