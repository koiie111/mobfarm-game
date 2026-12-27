<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
$converterActionCount=count(array_intersect(['all','one','money_one','money_ten','money_all'], array_keys($_GET)));
if ($converterActionCount > 1) { csrf_check(); http_response_code(400); return; }

   $count1=6;
$count1=floor($ku['dostig']/5)+$count1;
$count1=floor($ku['cook_mas']/500)+$count1;
if(isset($flowerbed_act))$count1=$count1+$flowerbed_act;

   $time_rub=floor(86400/$count1);
   $time1=$time-$ku['time_obmen'];
   $col_rub=floor($time1/$time_rub);
         if($col_rub>$count1)$col_rub=$count1;

if(isset($_GET['all']) || isset($_GET['one']))
{
csrf_check();
$uid=(int)$ku['id'];
$all=isset($_GET['all']);
$converterToken=$_GET['once'] ?? null;
$need_mcr=0;
$converted=db_tx(function () use ($uid, $all, $count1, $time_rub, $time, &$need_mcr, $converterToken) {
    $last=db_val('SELECT `time_obmen` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if ($last === null) return false;
    if (!action_token_consume_tx($uid, 'converter', $converterToken)) return false;
    $available=max(0, min($count1, floor(($time-(int)$last)/$time_rub)));
    if ($available < 1) return 'unavailable';
    $amount=$all ? $available : 1;
    $need_mcr=1000*$amount;
    if (!wallet_spend($uid, 'money', (int)$need_mcr)) return false;
    wallet_add($uid, 'rubies', (int)$amount);
    if ($available >= $count1) {
        $next=$all ? $time : $time-$time_rub*($available-1);
    } else {
        $next=(int)$last+$amount*$time_rub;
    }
    if (db_exec('UPDATE `kolhoz_user` SET `time_obmen` = ? WHERE `id` = ?', [$next, $uid]) < 0) throw new RuntimeException('Не удалось обновить время обмена');
    return true;
});
if (http_response_code() === 409) exit;
if ($converted === false) {
    wallet_refresh($ku);
    $_SESSION['no_money']=max(0, $need_mcr-$ku['money']);
}
header("Location:?converter");
exit;
}
elseif(isset($_GET['money_one']) || isset($_GET['money_ten']) || isset($_GET['money_all']))
{
csrf_check();
$need_mcr=isset($_GET['money_one']) ? 1 : (isset($_GET['money_ten']) ? 10 : 100);
$mok=2000*$need_mcr;
$uid=(int)$ku['id'];
$converterToken=$_GET['once'] ?? null;
$converted=db_tx(function () use ($uid, $need_mcr, $mok, $converterToken) {
    if (!action_token_consume_tx($uid, 'converter', $converterToken)) return false;
    if (!wallet_spend($uid, 'rubies', $need_mcr)) return false;
    wallet_add($uid, 'money', (int)$mok);
    return true;
});
if (http_response_code() === 409) exit;
if (!$converted) {
    wallet_refresh($ku);
    $_SESSION['no_rubies']=max(0, $need_mcr-$ku['rubies']);
}
header("Location:?converter");
exit;
}

$converterPageToken=action_token_issue((int)$ku['id'], 'converter');
?>
<div class="event"><h1>Обменный пункт</h1></div>
<div class="content">
<div class="block">
<h3>Обменять на монеты</h3>
<ul>
<li>
<img width="16" height="16" src="images/icons/convert.png" alt="o"> <a href="?converter&money_one<?php echo csrf_q()."&once=$converterPageToken"; ?>">Обменять</a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"> 1 рубин
на <img width="16" height="16" src="images/icons/money.png" alt="o"> 2000 монет.
</li>
<li>
<img width="16" height="16" src="images/icons/convert.png" alt="o"> <a href="?converter&money_ten<?php echo csrf_q()."&once=$converterPageToken"; ?>">Обменять</a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"> 10 рубинов на <img width="16" height="16" src="images/icons/money.png" alt="o"> 20000 монет.
</li>
</ul>
<li>
<img width="16" height="16" src="images/icons/convert.png" alt="o"> <a href="?converter&money_all<?php echo csrf_q()."&once=$converterPageToken"; ?>">Обменять</a> <img width="16" height="16" src="images/icons/ruby.png" alt="o"> 100 рубинов на <img width="16" height="16" src="images/icons/money.png" alt="o"> 200000 монет.
</li>
</ul>
<h3>Обменять на рубины</h3>
<div>
<img width="16" height="16" src="images/icons/convert.png" alt="o">
<?php 
if($col_rub>0)echo "<a href='?converter&one".csrf_q()."&once=$converterPageToken'>Обменять</a> <img width='16' height='16' src='images/icons/money.png' alt='o'> 1000 монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 1 рубин.<br></div><div><img width='16' height='16' src='images/icons/convert.png' alt='o'> <a href='?converter&all".csrf_q()."&once=$converterPageToken'>Обменять</a> <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".($col_rub*1000)."</span> монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$col_rub</span> рубинов.<br/>";
else echo "<span>Обменять</span> <img width='16' height='16' src='images/icons/money.png' alt='o'> 1000 монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 1 рубин.<br>";
echo "</div>
<div class='minor ptm'>Сейчас доступно к обмену:
<span class='title'>$col_rub</span> / <span class='title'>$count1</span>";
?>
 (зависит от количества достижений и <a href='?shop=flowerbed'>Клумбы</a>).</div>
</div>
<?php 
include_once 'inc/foot.php';
?>
