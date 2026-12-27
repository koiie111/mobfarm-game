<?php
require_once __DIR__ . '/lib/action_token.php';

if (!isset($ku) || !is_array($ku) || empty($ku['id'])) { http_response_code(403); return; }
require_once __DIR__ . '/lib/catalog.php';
if (!isset($ank['id']) || (int)$ank['id'] !== (int)($_GET['presents'] ?? 0)) { http_response_code(404); return; }
$anku=$ank;
if(isset($_GET['do']))
{
if(isset($_GET['cat']) && intval($_GET['cat'])!=NULL && ($cat=db_row('SELECT * FROM `kolhoz_gift_cat` WHERE `id` = ?', [intval($_GET['cat'])])))
{
if(isset($_GET['gift']) && intval($_GET['gift'])!=NULL && ($gift=db_row('SELECT * FROM `kolhoz_gift` WHERE `id` = ? AND `id_cat` = ?', [intval($_GET['gift']), (int)$cat['id']])))
{
if(isset($_GET['ok']))
{
csrf_check();
$msg=antimat($_POST['msg']);
$giftMessageLimit=(int)app_config_get('GIFT_MESSAGE_MAX_CHARS');
if(strlen2($msg)>$giftMessageLimit)
{
$err=1;
echo "Сообщение длиннее {$giftMessageLimit}-ти символов";
}
if(!isset($err))
{
$uid=(int)$ku['id'];
$recipient=(int)$ank['id'];
$giftId=(int)$gift['id'];
$price=(int)$gift['cena'];
$giftLimit=defined('GIFT_RATE_LIMIT') ? max(1, (int)constant('GIFT_RATE_LIMIT')) : 5;
$giftToken=$_POST['once'] ?? null;
$giftReason=null;
$giftWindow=defined('GIFT_RATE_WINDOW_SECONDS') ? max(1, (int)constant('GIFT_RATE_WINDOW_SECONDS')) : 60;
$bought=db_tx(function () use ($uid, $recipient, $giftId, $price, $msg, $time, $giftLimit, $giftWindow, $giftToken, &$giftReason) {
// Одна блокировка отправителя сериализует параллельные попытки без второго порядка блокировок игроков.
if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
if (!action_token_consume_tx($uid, 'gift:'.$recipient.':'.$giftId, $giftToken)) return false;
$blocked=db_val('SELECT COUNT(*) FROM `kolhoz_blacklist` WHERE `id_user` = ? AND `id_ank` = ?', [$recipient, $uid]);
if ($blocked === null) throw new \RuntimeException('Не удалось проверить ограничения подарка');
if ((int)$blocked > 0) { $giftReason='blocked'; return false; }
$recent=db_val('SELECT COUNT(*) FROM `kolhoz_gifts` WHERE `id_kont` = ? AND `id_user` = ? AND `time` > ?', [$uid, $recipient, $time-$giftWindow]);
if ($recent === null) throw new \RuntimeException('Не удалось проверить частоту подарков');
if ((int)$recent >= $giftLimit) { $giftReason='rate'; return false; }
if ($price < 0) return false;
if ($price > 0 && !wallet_spend($uid, 'money', $price)) return false;
if (db_exec('INSERT INTO `kolhoz_gifts` SET `id_user` = ?, `id_kont` = ?, `msg` = ?, `time` = ?, `id_gift` = ?', [$recipient, $uid, $msg, $time, $giftId]) !== 1) throw new \RuntimeException('Не удалось сохранить подарок');
return true;
});
if (http_response_code() === 409) exit;
if($giftReason === 'blocked') {
echo "<div class='content'>Получатель не принимает ваши подарки.</div>";
} elseif($giftReason === 'rate') {
echo "<div class='content'>Вы отправляете подарки слишком часто. Попробуйте позже.</div>";
} elseif($bought === true) {
header("Location:?user=$ank[id]"); exit;
} else {
wallet_refresh($ku);
$_SESSION['no_money']=max(0, $price-$ku['money']);
header("Location:?presents=$ank[id]&do&cat=$cat[id]&gift=$gift[id]"); exit;
}
}

}
echo "<div class='event'><h1>Подарок для ".hsc($anku['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
$giftActionToken=action_token_issue((int)$ku['id'], 'gift:'.(int)$ank['id'].':'.(int)$gift['id']);
echo "<img src='images/gifts/$gift[id].png' alt='o' width='96' height='96'><br><span class='title'>".hsc($gift['name'])."</span><br><div class='small minor'>Сообщение к подарку (необязательно):</div><form action='?presents=$ank[id]&do&cat=$cat[id]&gift=$gift[id]&ok' method='post'>".csrf_field()."<input type='hidden' name='once' value='$giftActionToken'><label><textarea class='wide' rows='5' name='msg'></textarea><br></label><input type='submit' value='Отправить' name='ok'></form>";
}
else
{
echo "<div class='event'><h1><a href='?presents=$ank[id]&do'>Виды подарков</a> / Подарок для ".hsc($anku['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<ul>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_gift` WHERE `id_cat` = '$cat[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$q=db_querll("SELECT * FROM `kolhoz_gift` WHERE `id_cat` = '$cat[id]' ORDER BY `id` DESC LIMIT $start, $set[p_str]");
while($post=db_fetch_array($q))
{
echo "<li class='pb'><img src='images/gifts/$post[id].png' alt='o' width='96' height='96'><br><span class='title'>".hsc($post['name'])."</span><br><span class='small minor'>Цена <span><img width='16' height='16' src='images/icons/money.png' alt='o'> <span class='title'>$post[cena]</span></span></span><br><a href='?presents=$ank[id]&do&cat=$cat[id]&gift=$post[id]'>Подарить</a></li>";
}
if ($k_page>1)str("?presents=$ank[id]&do&cat=$cat[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
}
}
else
{
echo "<div class='event'><h1>Подарок для ".hsc($anku['nick'])."</h1></div>";
echo '<div class="content"><div class="content block">';
echo "<ul>";
$q=db_querll("SELECT * FROM `kolhoz_gift_cat`");
while($post=db_fetch_array($q))
{
echo "<li><img src='images/icons/gift.png' alt='o' width='16' height='16'> <a href='?presents=$ank[id]&do&cat=$post[id]'><span>".hsc($post['name'])."</span></a></li>";
}
}
echo "</ul><div></div></div>";
}
elseif(isset($_GET['del']) && ($ku['id']==$ank['id'] || is_admin($ku)) && intval($_GET['del'])!=NULL && (int)db_val('SELECT COUNT(*) FROM `kolhoz_gifts` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), (int)$ank['id']])!=0)
{
csrf_check();
db_exec('DELETE FROM `kolhoz_gifts` WHERE `id` = ? AND `id_user` = ?', [intval($_GET['del']), (int)$ank['id']]);
header("Location:?presents=$ank[id]"); exit;
}
else
{
echo "<div class='event'><h1>".($ank['id']==$ku['id']?"Мои подарки":"<a href='?user=$ank[id]'>".hsc($anku['nick'])."</a> / Подарки")."</h1></div>";
echo '<div class="content"><div class="content block">';
if(db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_gifts` WHERE `id_user` = '$ku[id]' AND `read` = '0'"),0)!=0 && $ank['id']==$ku['id'])
{
db_querll("UPDATE `kolhoz_gifts` SET `read` = '1' WHERE `id_user` = '$ku[id]' AND `read` = '0'");
header("Location:?presents=$ku[id]"); exit;
}
echo "<ul>";
$k_post = db_result(db_querll("SELECT COUNT(*) FROM `kolhoz_gifts` WHERE `id_user` = '$ank[id]'"),0);
if ($k_post==0)
{
echo "Список пуст...";
}
$k_page=k_page($k_post,$set['p_str']);
$page=page($k_page);
$start=$set['p_str']*$page-$set['p_str'];
$presentsDisplayGifts=null;
$q=db_querll("SELECT * FROM `kolhoz_gifts` WHERE `id_user` = ? ORDER BY `time` DESC LIMIT $start, $set[p_str]", [(int)$ank['id']]);
require_once __DIR__ . '/lib/message_authors.php';
$presentRows=[];
while($post=db_fetch_array($q)) $presentRows[]=$post;
$presentAuthors=message_author_rows($presentRows, ['id_kont']);
foreach($presentRows as $post)
{
$ank2=$presentAuthors[(int)$post['id_kont']] ?? null;
if (!$ank2) continue;
$anku2=$ank2;
$presentsDisplayGifts ??= catalog_display_rows('gift');
$gift=$presentsDisplayGifts[(int)$post['id_gift']] ?? false;
echo "<li class='pb'><div><img src='images/gifts/$gift[id].png' alt='o' width='96' height='96'></div><div><span class='title'>".hsc($gift['name'])."</span></div><div><div><span>Подарил".($anku2['pol']==0?"a":null)."</span> <span>";
echo on_k($ank2['id'], $ank2);
echo " <a class='' href='?user=$ank2[id]'>".nc($ank2['id'], $ank2)."</a></span> <div class='minor'> (<span>".vremja($post['time'])."</span>)</div></div><div><span class='small title'><p>".output_text($post['msg'], $ank2['id'], $ank2)."</p></span></div>";
if($ku['id']==$ank['id'] || is_admin($ku))echo "<div><a class='small minor' href='?presents=$ank[id]&del=$post[id]".csrf_q()."'>[удалить]</a></div>";
echo "</div></li>";
}
if ($k_page>1)str("?presents=$ank[id]&",$k_page,$page); // Вывод страниц
echo "</ul>";
echo "</div>";
}
include_once 'inc/foot.php';
?>
