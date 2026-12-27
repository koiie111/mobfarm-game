<?php
// Эти страницы подключает диспетчер после проверки текущего игрока.
if (!isset($ku) || !is_array($ku) || !isset($ku['id'], $ku['level']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once __DIR__ . '/lib/action_token.php';
require_once __DIR__ . '/lib/experience.php';
if($ku['level']<1){
echo "<div class='content'>";
echo "<div class='content block'>";
echo"Лотерея доступна с 35 уровня!";
include_once 'inc/foot.php';
exit;
}
if(isset($_GET['start']))
{
csrf_check();
$money=100;
$catToken=$_GET['once'] ?? null;
$effects = array_intersect_key(get_defined_vars(), array_flip(['drakon_act', 'school_act', 'vtr_act', 'sc_act', 'lib_act', 'dexp']));
$played=db_tx(function () use (&$ku, $money, $time, $catToken, &$rat, &$rating, &$pme, &$pm, &$pre, &$pr, &$timee, &$rshe, &$ryae, &$rde, &$rsce, &$rvte, &$rhpe, $effects) {
if (!action_token_consume_tx((int)$ku['id'], 'cat', $catToken)) return false;
if (!wallet_spend((int)$ku['id'], 'money', $money)) return false;
$rm=random_int(0,100);
$rr=random_int(0,100);
$rsh=random_int(0,100);
$rya=random_int(0,100);
$rd=random_int(0,100);
$rsc=random_int(0,100);
$rvt=random_int(0,100);
$rhp=random_int(0,100);
if($ku['level']>=1 && $ku['level']<99999999999)
{
$rrat=300;
$rating=intval("".$rrat."0");
$rat=experience_universal((string)$rating, $effects, isset($effects['dexp']));
$rating=$rat;
if($rm==10 || $rm==40 || $rm==70 || $rm==100)
{
$pm="".random_int(1,10)."00000";
$pm=intval($pm);
$pme=1;
}
if($rr==10 || $rr==40 || $rr==70 || $rr==100)
{
$pr="".random_int(1,20)."0";
$pre=1;
}
}
if($ku['level']>=40 && $ku['level']<45)
{
$rrat=300;
$rating=intval("".$rrat."000");
$rat=experience_universal((string)$rating, $effects, isset($effects['dexp']));
$rating=$rat;
if($rm==10 || $rm==40 || $rm==70 || $rm==100)
{
$pm="".random_int(1,10)."000000";
$pm=intval($pm);
$pme=1;
}
if($rr==10 || $rr==40 || $rr==70 || $rr==100)
{
$pr="".random_int(1,50)."0";
$pre=1;
}
}
elseif($ku['level']>=45)
{
$rrat=300;
$rating=intval("".$rrat."000");
$rat=experience_universal((string)$rating, $effects, isset($effects['dexp']));
$rating=$rat;
if($rm==10 || $rm==40 || $rm==70 || $rm==100)
{
$pm="".random_int(1,10)."0000";
$pm=intval($pm);
$pme=1;
}
if($rr==10 || $rr==40 || $rr==70 || $rr==100)
{
$pr="".random_int(1,10)."00";
$pre=1;
}
}
wallet_adjust((int)$ku['id'], 'rating', $rat);
update_mc($rat);

if(isset($pme))wallet_adjust((int)$ku['id'], 'money', $pm);

if(isset($pre))wallet_adjust((int)$ku['id'], 'rubies', $pr);


if($rsh==10 || $rsh==40 || $rsh==70 || $rsh==100)
{
$timee=3600;
if (db_exec('UPDATE `kolhoz_user` SET `time_shmel` = GREATEST(COALESCE(`time_shmel`, 0), ?) + ? WHERE `id` = ?', [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить временный приз');
$rshe=1;
}
if($rya==10 || $rya==40 || $rya==70 || $rya==100)
{
$timee=3600;
if (db_exec('UPDATE `kolhoz_user` SET `time_yastreb` = GREATEST(COALESCE(`time_yastreb`, 0), ?) + ? WHERE `id` = ?', [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить временный приз');
$ryae=1;
}
if($rd==10 || $rd==40 || $rd==70 || $rd==100)
{
$timee=3600;
if (db_exec('UPDATE `kolhoz_user` SET `time_drakon` = GREATEST(COALESCE(`time_drakon`, 0), ?) + ? WHERE `id` = ?', [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить временный приз');
$rde=1;
}
if($rsc==10 || $rsc==40 || $rsc==70 || $rsc==100)
{
$timee=3600;
if (db_exec('UPDATE `kolhoz_user` SET `scarecrow_time` = GREATEST(COALESCE(`scarecrow_time`, 0), ?) + ? WHERE `id` = ?', [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить временный приз');
$rsce=1;
}
if($rvt==10 || $rvt==40 || $rvt==70 || $rvt==100)
{
$timee=3600;
if (db_exec('UPDATE `kolhoz_user` SET `vetriak_time` = GREATEST(COALESCE(`vetriak_time`, 0), ?) + ? WHERE `id` = ?', [$time, $timee, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить временный приз');
$rvte=1;
}
if($rhp==10 || $rhp==40 || $rhp==70 || $rhp==100)
{
$timee=3600;
$ps=300;
if (db_exec('UPDATE `kolhoz_user` SET `hydropinics_time` = GREATEST(COALESCE(`hydropinics_time`, 0), ?) + ?, `hydropinics_type` = ? WHERE `id` = ?', [$time, $timee, $ps, (int)$ku['id']]) < 0) throw new \RuntimeException('Не удалось начислить гидропонику');
$rhpe=1;
}
echo "<div class='feedback'><img width='16' height='16' src='images/icons/experience.png' alt='o'> Опыт +<span>$rat</span></div>";
return true;
});
if (http_response_code() === 409) exit;
if (!$played)
{
wallet_refresh($ku);
$_SESSION['no_money']=max(0,$money-$ku['money']);
header("Location:?lottery"); exit;
}
}
$catPageToken=action_token_issue((int)$ku['id'], 'cat');
echo "<div class='event'><h1>Покормить кота</h1></div>";
echo "<div class='content'><div class='content block'>";
echo "<img src='images/cat.png' class='portrait'>";
echo "<li class='pt minor'>Кот любит сметанку! Он даст бонус к максимальной
энергии и один из редких
материалов!</li>";
echo "<br><br><li><img width='16' height='16' src='images/icons/cream.png' alt='o'>
<a href='?kot&start=1".csrf_q()."&once=$catPageToken'>Покормить</a> <span> за <img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>100 монет.</span></span>
</li>";
if(isset($played) && $played)
{
echo "<li class='title pt'>Кот вам дал:</li>";
echo "<li><span><ul>";
echo "<li><span><img width='16' height='16' src='images/icons/experience.png' alt='o'> <span class='title'>$rat</span><span class='minor'></span></span></li>";
if(isset($pme))echo "<li><span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>".number_format($pm)."</span></li>";
if(isset($pre))echo "<li><span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$pr</span></li>";
echo "<li></li></ul></span></li>";
if(isset($rsce))echo "<li><span><img width='48' height='48' src='images/scarecrow.png' alt='o'> Пугало на <span class='title'>".time_left($timee)."</span></li>";
if(isset($rvte))echo "<li><span><img width='48' height='48' src='images/vetriak.png' alt='o'> Ветряк на <span class='title'>".time_left($timee)."</span></li>";
if(isset($rhpe))echo "<li><span><img width='48' height='48' src='images/hydropinics.png' alt='o'> Гидропоника на <span class='title'>".time_left($timee)."</span></li>";
if(isset($rshe))echo "<li><span><img width='48' height='48' src='images/bumblebee1.png' alt='o'> Шмель на <span class='title'>".time_left($timee)."</span></li>";
if(isset($ryae))echo "<li><span><img width='48' height='48' src='images/hawk1.png' alt='o'> Ястреб на <span class='title'>".time_left($timee)."</span></li>";
if(isset($rde))echo "<li><span><img width='48' height='48' src='images/dragon1.png' alt='o'> Дракон на <span class='title'>".time_left($timee)."</span></li>";
}
echo "<li class='pt minor'>Я могу минимум дать<img width='16' height='16' src='images/icons/experience.png' alt='o'> 6000 k</li>";
echo "</ul></div>";
include_once 'inc/foot.php';
?>