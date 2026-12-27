<?php
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
if (!isset($ct, $time) || !is_array($ct) || empty($ct['id'])) { http_response_code(404); return; }
if (isset($_GET['money'], $_GET['rubies'])) { csrf_check(); http_response_code(400); return; }
require_once 'inc/lib/action_token.php';
if(isset($_GET['rating']) && (isset($_GET['rubies']) || isset($_GET['money'])))include_once 'inc/mr_rat_ct.php';
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Касса</h1></div>";
$cashCurrency=null;
$cashAmount=0;
if(isset($_GET['rubies']) && in_array(intval($_GET['rubies']),array(100,1000,5000,10000,50000,100000,500000)))
{
$cashCurrency='rubies';
$cashAmount=intval($_GET['rubies']);
}
elseif(isset($_GET['money']) && in_array(intval($_GET['money']),array(1000,5000,10000,50000,100000,500000,1000000,5000000,10000000,50000000,100000000)))
{
$cashCurrency='money';
$cashAmount=intval($_GET['money']);
}
if ($cashCurrency !== null)
{
csrf_check();
$cashScope='collective_cash:' . (int)$ct['id'];
$cashToken=$_GET['once'] ?? null;
$paid=db_tx(static function () use ($ku, $ct, $cashCurrency, $cashAmount, $time, $cashScope, $cashToken): bool {
    $uid=(int)$ku['id']; $ctid=(int)$ct['id'];
    if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
    if (db_val('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]) === null) return false;
    if (db_val('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid, $ctid]) === null) return false;
    if (!action_token_consume_tx($uid, $cashScope, $cashToken)) return false;
    if (!wallet_spend((int)$ku['id'], $cashCurrency, $cashAmount)) return false;
    ct_wallet_add((int)$ct['id'], $cashCurrency, $cashAmount);
    return db_exec('INSERT INTO `kolhoz_collective_cash` (`id_user`, `id_collective`, `count`, `type`, `time`) VALUES (?, ?, ?, ?, ?)', [$ku['id'], $ct['id'], $cashAmount, $cashCurrency, $time]) === 1;
});
if (http_response_code() === 409) exit;
if ($paid) {
    $ct[$cashCurrency]=db_val("SELECT `$cashCurrency` FROM `kolhoz_collective` WHERE `id` = ?", [$ct['id']]);
} else {
    wallet_refresh($ku);
    ct_wallet_sync_snapshot((int)$ct['id'], $cashCurrency);
    if ($cashCurrency === 'rubies') no_rubies(max(0, $cashAmount-$ku['rubies']));
    else no_money(max(0, $cashAmount-$ku['money']));
}
}
?>
<?php $cashPageToken = (isset($_GET['rubies']) || isset($_GET['money'])) ? action_token_issue((int)$ku['id'], 'collective_cash:' . (int)$ct['id']) : null; ?>
<div class="content">
<div class="content block">
<div>
<ul class="minor">
<li>Рубины: <span class="title"><img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title"><?php  echo $ct['rubies'];?></span></span></li>
<li>Монеты: <span class="title"><img width="16" height="16" src="images/icons/money.png" alt="o">
<span class="title"><?php  echo $ct['money'];?></span></span></li>
</ul>
</div>
<div>
<h3>Взносы</h3>
<ul>
<li><a href="?collective=<?php  echo $ct['id']."&cash".(!isset($_GET['rubies'])?"&rubies":null)."";?>">Внести в кассу <img width="16" height="16" src="images/icons/ruby.png" alt="o"> рубины</a><br>
<?php 
if(isset($_GET['rubies']))
{
?>
<div class="content block">
<ul class="minor">
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=100<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">100</span></span> рубин</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=1000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">1 тыс</span></span> рубинов</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=5000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">5 тыс</span></span> рубинов</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=10000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">10 тыс</span></span> рубинов</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=50000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">50 тыс</span></span> рубинов</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=100000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">100 тыс.</span></span>
рубинов</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&rubies=500000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">500 тыс.</span></span> рубинов</a></li>
</ul>
</div>
<?php 
}
?>
</li>
<li><a href="?collective=<?php  echo $ct['id']."&cash".(!isset($_GET['money'])?"&money":null)."";?>">Внести в кассу <img width="16" height="16" src="images/icons/money.png" alt="o"> монеты</a><br>
<?php 
if(isset($_GET['money']))
{
?>
<div class="content block">
<ul class="minor">
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=1000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">1 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=5000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">5 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=10000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">10 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=50000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">50 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=100000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">100 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=500000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">500 тыс.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=1000000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">1 млн.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=5000000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">5 млн.</span></span> монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=10000000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img
width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">10 млн.</span></span> монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=50000000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">50 млн.</span></span>
монет</a></li>
<li>Внести <a href="?collective=<?php  echo $ct['id'];?>&cash&money=100000000<?php echo csrf_q() . "&once=" . $cashPageToken; ?>"><span><img width="16" height="16" src="images/icons/money.png" alt="o"> <span class="title">100 млн.</span></span> монет</a></li>
</ul>
</div>
<?php 
}
?>
</li>
</ul>
</div>
<div>
<h3>Плательщики</h3>
<ul>
<li><a href="?collective=<?php  echo $ct['id'];?>&cash&rating&rubies">Рейтинг по взносу <img width="16" height="16" src="images/icons/ruby.png" alt="o"> рубинов за всё время</a></li>
<li><a href="?collective=<?php  echo $ct['id'];?>&cash&rating&rubies&week">Рейтинг по взносу <img width="16" height="16" src="images/icons/clock.png" alt="o"> рубинов за неделю</a></li>
<li><a href="?collective=<?php  echo $ct['id'];?>&cash&rating&money">Рейтинг по взносу <img width="16" height="16" src="images/icons/money.png" alt="o"> монет</a></li>
</ul>
</div>
</div>
<?php  include_once 'inc/foot.php';?>