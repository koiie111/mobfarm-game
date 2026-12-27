<?php 
if (!isset($ku) || !is_array($ku) || empty($ku['id']) || !isset($ku['level'], $ku['rubies'])) { http_response_code(403); return; }
require_once 'inc/lib/icon_economy.php';
if (isset($_GET['sell'], $_GET['ok']) || isset($_GET['clean'])) {
    csrf_check();
}
if (isset($_GET['sell'], $_GET['clean'])) { csrf_check(); http_response_code(400); exit; }
if (isset($_GET['sell']) && filter_var($_GET['sell'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 35]]) === false) { http_response_code(400); exit; }
if(isset($_GET['sell']) && $_GET['sell']!==NULL && !isset($_GET['ok'])){
$iconToken=action_token_issue((int)$ku['id'], 'icon_buy_'.(int)$_GET['sell']);
echo "<div class='event'><h1>Подтверждение</h1></div><div class='content'><div class='block'><ul class='block'><li><span class='title'>Вы уверены?</span></li><li class='pt'><img alt='' width='16' height='16' src='images/icons/tick.png'> <a href='?shop=iconka&sell=".(int)$_GET['sell']."&ok".csrf_q()."&once=$iconToken'><span> Да, подтверждаю</span></a></li><li><img alt='' width='16' height='16' src='images/icons/cross.png'> <a href='?shop=iconka'><span> Нет, отказываюсь</span></a></li></ul></div>";
}
if(isset($_GET['sell']) && $_GET['sell']!==NULL && isset($_GET['ok']))
{
$i=(int)$_GET['sell'];
$iconOutcome=icon_change((int)$ku['id'], $i, $_GET['once'] ?? null);
if ($iconOutcome === 'token') exit;
if ($iconOutcome === 'level') err_game("Покупать можно с 15 уровня.");
elseif ($iconOutcome === 'invalid' || $iconOutcome === 'unavailable') err_game("Произошла ошибка");
elseif ($iconOutcome === 'funds') {
wallet_refresh($ku);
$_SESSION['no_rubies']=1000-$ku['rubies'];
header("Location:?shop=iconka");
exit;
} else {
$_SESSION['msg']='Иконка успешно куплена';
header("Location:?shop=iconka");
exit;
}

}elseif(!isset($_GET['sell'])){
if(isset($_GET['clean'])){
$iconOutcome=icon_change((int)$ku['id'], null, $_GET['once'] ?? null);
if ($iconOutcome === 'token') exit;
if ($iconOutcome === 'ok') $_SESSION['msg']='Иконка успешно изменена';
elseif ($iconOutcome === 'funds') $_SESSION['no_rubies']=1;
else { http_response_code(403); exit; }
header("Location:?shop=iconka");
exit;
}

echo "<div class='event'><h1>Иконки</h1></div>
<div class='content'>
<div class='block'>
<div>";
if($ku['pol']==1){$pref='male';}elseif($ku['pol']==0){$pref='female';}
$i=1;
While($i<=35){
if($i==1){$name='Печаль';$cena=1000;}
if($i==2){$name='Радость';$cena=1000;}
if($i==3){$name='Энтузиазм';$cena=1000;}
if($i==4){$name='Нежность';$cena=1000;}
if($i==5){$name='Любопытство';$cena=1000;}
if($i==6){$name='Авантюризм';$cena=1000;}
if($i==7){$name='Крутизна';$cena=1000;}
if($i==8){$name='Злость';$cena=1000;}
if($i==9){$name='Окрыленность';$cena=1000;}
if($i==10){$name='Ирония';$cena=1000;}
if($i==11){$name='Безразличие';$cena=1000;}
if($i==12){$name='Гламур и пафос';$cena=1000;}
if($i==13){$name='Музыка';$cena=1000;}
if($i==14){$name='Дикий запад';$cena=1000;}
if($i==15){$name='Царская особа';$cena=1000;}
if($i==16){$name='С райончика';$cena=1000;}
if($i==17){$name='Рок-н-рол жив';$cena=1000;}
if($i==18){$name='Помощник Санты';$cena=1000;}
if($i==19){$name='Пряник';$cena=1000;}
if($i==20){$name='Снеговик';$cena=1000;}
if($i==21){$name='Новый Год';$cena=1000;}
if($i==22){$name='Красный колпак';$cena=1000;}
if($i==23){$name='14 февраля 1';$cena=1000;}
if($i==24){$name='14 февраля 2';$cena=1000;}
if($i==25){$name='14 февраля 3';$cena=1000;}
if($i==26){$name='14 февраля 4';$cena=1000;}
if($i==27){$name='Украина';$cena=1000;}
if($i==28){$name='Админу';$cena=1000;}
if($i==29){$name='тест';$cena=1000;}
if($i==30){$name='тест';$cena=1000;}
if($i==31){$name='тест';$cena=1000;}
if($i==32){$name='тест';$cena=1000;}
if($i==33){$name='тест';$cena=1000;}
if($i==34){$name='тест';$cena=1000;}
if($i==35){$name='Россия';$cena=1000;}
echo '<img width="16" height="16" alt="" src="images/iconka/'.$i.'_'.$pref.'.png"/><span class="title"> '.$name.'</span>';
echo"".($ku['level']>=15?" <a href='?shop=iconka&sell=".$i."'/>купить</a> за <span><img width='16' height='16' src='images/icons/ruby.png' alt=''/> <span class='title'>".$cena."</span>":"<span class='minor'> доступно с 15 уровня.</span>")."";
echo'<br/><li class="pt">';


$i++;
}
if(!empty($ku['iconka'])) {
$iconCleanToken=action_token_issue((int)$ku['id'], 'icon_clean');
echo "<li><img width='16' height='16' src='images/icons/cross.png' alt='o'> <a href='?shop=iconka&clean".csrf_q()."&once=$iconCleanToken'>Вернуть стандартную</a>";
}
echo'</div>';}
?>
