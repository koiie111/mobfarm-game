<?php
require_once __DIR__ . '/lib/plant_availability.php';
if (!isset($ku) || !is_array($ku) || !isset($ku['id']) || (int)$ku['id']<1) { http_response_code(403); return; }
require_once 'inc/lib/action_token.php';
if (isset($_GET['in'],$_GET['ok'])) {
    csrf_check();
    $uid=(int)$ku['id']; $selected=(int)($_GET['select'] ?? 0); $orderId=(int)($_GET['order'] ?? 0); $once=$_GET['once'] ?? null;
    $joined=db_tx(static function () use ($uid,$selected,$orderId,$once,$time): bool {
        $user=db_row('SELECT `goscomp` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,'competition:'.$orderId.':'.$selected,$once)) return false;
        if ((int)$user['goscomp']!==0) return false;
        $member=db_row('SELECT `id_collective` FROM `kolhoz_collective_user` WHERE `id_user` = ? LIMIT 1',[$uid]);
        if (!$member) return false;
        $ctid=(int)$member['id_collective'];
        if (!db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE',[$ctid]) ||
            !db_row('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE',[$uid,$ctid])) return false;
        $order=db_row("SELECT `id` FROM `kolhoz_collective_gos` WHERE `active` = '1' ORDER BY `time` DESC LIMIT 1 FOR UPDATE");
        if (!$order || (int)$order['id']!==$orderId || !farm_can_plant($selected) || !db_row('SELECT `id` FROM `kolhoz_plant` WHERE `id` = ? FOR SHARE',[$selected])) return false;
        if (!wallet_spend($uid,'rubies',20)) return false;
        return db_exec("UPDATE `kolhoz_user` SET `goscomp` = '1', `goscomp_plant` = ?, `goscomp_time` = ? WHERE `id` = ? AND `goscomp` = '0'",[$selected,$time,$uid])===1;
    });
    if (http_response_code()===409) return;
    if ($joined) { $_SESSION['msg']='Вы успешно добавлены в список участников!'; header('Location:?comp'); exit; }
    wallet_refresh($ku);
    if ($ku['rubies']<20) no_rubies(max(0,20-$ku['rubies']));
    else err_game('Участие недоступно.');
    return;
}

if(isset($_GET['in']))
{
if(isset($mc))
{
if($ku['goscomp']==0)
{
if(isset($_GET['select']) && farm_can_plant((int)$_GET['select']) && ($plant=db_row("SELECT * FROM `kolhoz_plant` WHERE `id` = ?", [intval($_GET['select'])])))
{
$cena=20;
if (isset($gos['id'])) {
$orderId=(int)$gos['id'];
$competitionToken=action_token_issue((int)$ku['id'],'competition:'.$orderId.':'.(int)$plant['id']);
podtv("?comp&in&select=$plant[id]&order=$orderId&ok".csrf_q()."&once=$competitionToken","?comp&in");
} else err_game('Госзаказ недоступен.');
include_once 'inc/foot.php';
}

echo "<div class='event'><h1><a href='?comp'>Госконкурс</a> / Принять участие</h1></div>";
echo "<div class='content'>";
echo "<div class='content block'>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_plant` WHERE ".farm_available_sql()),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_plant` WHERE ".farm_available_sql()." ORDER BY `level`, `id` LIMIT ?, 10", [(int)$start]);
echo "<ul>";
while($post=db_fetch_array($q))
{
echo "<li style='padding-bottom:8px'><div><img width='16' height='16' src='images/icons/tomato.png' alt='o'> <a href='?comp&in&select=$post[id]'>".hsc($post['name'])."</a></div></li>";
}
if ($k_page>1)str("?comp&in&",$k_page,$page); // Вывод страниц
echo "<div class='pt minor'>Стоимость участия - <img width='16' height='16' src='images/icons/ruby.png' alt='o'><span class='title'>20</span> рубинов</div>";
echo "</ul>";
echo "</div>";
include_once 'inc/foot.php';


}
else err_game("Вы уже находитесь в списке участников.");
}
else err_game("Для начала вступите в колхоз.");
}
?>

<div class="event"><h1>Госконкурс</h1></div>
<div class="content">
<div class="content block">
<h3>Что это такое?</h3>
<div><span class='epic'>Госконкурс</span> позволит вам выиграть <span>рубины</span> с помощью вашей интуиции и фортуны! Смысл в том, что вы выбираете то или иное растение, думая о том, что именно оно будет выбрано в следующем госзаказе!<br>
Победителем станет тот, кто выбрал верное растение самым первым! Победитель получает <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">500</span> рубинов!<br>
Кто занял второе место получает <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">250</span> рубинов и третье - <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">100</span> рубинов<br/>
Все остальные участники получают по <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title">10</span> рубинов.<br>
Это простой способ заработать "халявные" рубины!
</div>
<div>
<img width="16" height="16" src="images/icons/present.png" alt="o"> <a href="?comphistory">Завершенные госконкурсы</a>
</div>
<div><img width="16" height="16" src="images/icons/trophy.png" alt="o"> <a href="?comp&in">Принять участие</a></div>
</div>
<div>
<?php  include_once 'inc/foot.php'; ?>