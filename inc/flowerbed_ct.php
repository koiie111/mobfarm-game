<?php 
if (!isset($ct) || !is_array($ct) || empty($ct['id'])) { http_response_code(404); return; }
if (!isset($ku, $mc, $mcu, $time) || !is_array($ku) || !is_array($mc) || !is_array($mcu)
    || !isset($ku['id'], $mc['id'], $mcu['status'])) { http_response_code(403); return; }
if (isset($_GET['buy'], $_GET['ok'], $_GET['convert'])) {
    csrf_check(); http_response_code(400); exit;
}
if (isset($_GET['buy'], $_GET['ok']) || isset($_GET['convert'])) csrf_check();
// Один шаг обмена должен занимать хотя бы секунду (10 рубинов в сутки на уровень).
$validFlowerLevel = static fn(int $level): bool => $level > 0 && $level <= intdiv(86400, 10);
if (!$validFlowerLevel((int)($ct['level'] ?? 0))) {
    http_response_code(409); echo '<div class="content">Цветник временно недоступен.</div>'; exit;
}
require_once 'inc/lib/action_token.php';
$flowerAction = isset($_GET['buy'], $_GET['ok']) ? 'buy' : (isset($_GET['convert']) ? 'convert' : null);
if ($flowerAction !== null) {
    csrf_check();
    $flowerScope = 'collective_flowerbed_' . $flowerAction . ':' . (int)$ct['id'];
    $flowerToken = $_GET['once'] ?? null;
    $flowerAmount = $flowerAction === 'convert' ? intval($_GET['convert']) : 0;
    $flowerInvalidLevel = false;
    $flowerChanged = db_tx(static function () use ($ku, $ct, $time, $flowerAction, $flowerScope, $flowerToken, $flowerAmount, $validFlowerLevel, &$flowerInvalidLevel): bool {
        $uid=(int)$ku['id']; $ctid=(int)$ct['id'];
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        $current=db_row('SELECT `id`, `flowerbed`, `level`, `time_obmen`, `money`, `rubies` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]);
        if ($current === null) return false;
        $member=db_row('SELECT `status` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid,$ctid]);
        if ($member === null || ($flowerAction === 'buy' ? (int)$member['status'] !== 1 : (int)$member['status'] > 3)) return false;
        if (!action_token_consume_tx($uid, $flowerScope, $flowerToken)) return false;
        if (!$validFlowerLevel((int)$current['level'])) { $flowerInvalidLevel = true; return false; }
        if ($flowerAction === 'buy') {
            if ((int)$current['flowerbed'] !== 0 || !ct_wallet_spend($ctid, 'rubies', 1000)) return false;
            return db_exec("UPDATE `kolhoz_collective` SET `flowerbed` = '1' WHERE `id` = ? AND `flowerbed` = '0'", [$ctid]) === 1;
        }
        if ((int)$current['flowerbed'] !== 1) return false;
        $count_max=$current['level']*10;
        $time_rubies=intdiv(86400, $count_max);
        $time_mezh=$time-$current['time_obmen'];
        $count_rubies=(int)floor($time_mezh/$time_rubies);
        if($count_rubies>$count_max)$count_rubies=$count_max;
        $time_max=$current['time_obmen']+($time_rubies*$count_max);
        if (!in_array($flowerAmount, [1,10,50,$count_rubies]) || $flowerAmount <= 0 || $flowerAmount > $count_rubies) return false;
        $need_money=10000*$flowerAmount;
        if($current['money']<$need_money) return false;
        $newTime=$flowerAmount==$count_max?$time:($time>=$time_max?$time-($time_rubies*($count_max-$flowerAmount)):$current['time_obmen']+($flowerAmount*$time_rubies));
        if (!ct_wallet_spend($ctid, 'money', $need_money)) return false;
        if (db_exec("UPDATE `kolhoz_collective` SET `time_obmen` = ? WHERE `id` = ? AND `time_obmen` = ? AND `flowerbed` = '1'", [$newTime,$ctid,$current['time_obmen']]) !== 1) return false;
        ct_wallet_add($ctid, 'rubies', $flowerAmount);
        return true;
    });
    if (http_response_code() === 409) exit;
    if ($flowerInvalidLevel) { http_response_code(409); echo '<div class="content">Цветник временно недоступен.</div>'; exit; }
    if ($flowerChanged) {
        $fresh=db_row('SELECT `flowerbed`, `level`, `time_obmen`, `money`, `rubies` FROM `kolhoz_collective` WHERE `id` = ?', [(int)$ct['id']]);
        if ($fresh !== null) foreach ($fresh as $field=>$value) $ct[$field]=$mc[$field]=$value;
    } else {
        ct_wallet_sync_snapshot((int)$ct['id'], 'money');
        ct_wallet_sync_snapshot((int)$ct['id'], 'rubies');
    }
}
if ($ct['flowerbed']==0 && isset($_GET['buy']) && $mcu['status']==1 && !isset($_GET['ok'])) {
    if ($mc['rubies']>=1000) {
        $flowerBuyToken=action_token_issue((int)$ku['id'], 'collective_flowerbed_buy:' . (int)$ct['id']);
        echo '<div class="event"><h1>Подтверждение</h1></div><div class="content"><ul class="block"><li><span class="title">Вы уверены?</span></li><li class="pt"><img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?collective='.$ct['id'].'&flowerbed&buy&ok'.csrf_q().'&once='.$flowerBuyToken.'"><span>Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?collective='.$ct['id'].'&flowerbed"><span>Нет, отказываюсь</span></a></li></ul>';
        include_once 'inc/foot.php';
    } else no_rubies_ct(1000-$ct['rubies']);
}
if ($ct['flowerbed']==1) {
    $count_max=$ct['level']*10;
    $time_rubies=intdiv(86400, $count_max);
    $time_mezh=$time-$ct['time_obmen'];
    $count_rubies=(int)floor($time_mezh/$time_rubies);
    if($count_rubies>$count_max)$count_rubies=$count_max;
    $time_max=$ct['time_obmen']+($time_rubies*$count_max);
}

echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Цветник</h1></div>";
?>
<div class="content">
<div class="content block">
<div>
<img width="48" height="48" src="images/guildFlowerbed.png" alt="o" class="portrait">
<span class="epic">Цветник</span> - используется для украшения колхоза.
Разбивается цветник неподалеку от сельсовета и засаживается декоративными растениями.</div>
<?php 
if($ct['flowerbed']==1)echo "<span>Сейчас доступно рубинов к обмену: $count_rubies из
$count_max</span>";
?>
<div style="clear:both"></div>
<h3>Эффект</h3>
<div class="title">
Разведение Цветника дает возможность
обменивать монеты из колхозной кассы на рубины в
колхозную кассу.
</div>
<?php 
if($mc['id']==$mcu['status']<=3)
{
if($ct['flowerbed']==1)
{
$flowerConvertToken=action_token_issue((int)$ku['id'], 'collective_flowerbed_convert:' . (int)$ct['id']);
echo "<h3>Обменять на рубины</h3>\n";
echo "<div><img width='16' height='16' src='images/icons/convert.png' alt='o'> ".($count_rubies>=1?"<a href='?collective=$ct[id]&flowerbed&convert=1".csrf_q()."&once=$flowerConvertToken'>":"<span>")."Обменять".($count_rubies>=1?"</a>":"</span>")." <img width='16' height='16' src='images/icons/money.png' alt='o'> 10000 монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 1 рубин.<br/></div>";
echo "<div><img width='16' height='16' src='images/icons/convert.png' alt='o'> ".($count_rubies>=10?"<a href='?collective=$ct[id]&flowerbed&convert=10".csrf_q()."&once=$flowerConvertToken'>":"<span>")."Обменять".($count_rubies>=10?"</a>":"</span>")." <img width='16' height='16' src='images/icons/money.png' alt='o'> 100000 монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 10 рубинов.<br/></div>";
echo "<div><img width='16' height='16' src='images/icons/convert.png' alt='o'> ".($count_rubies>=50?"<a href='?collective=$ct[id]&flowerbed&convert=50".csrf_q()."&once=$flowerConvertToken'>":"<span>")."Обменять".($count_rubies>=50?"</a>":"</span>")." <img width='16' height='16' src='images/icons/money.png' alt='o'> 500000 монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> 50 рубинов.<br/></div>";
if($count_rubies>1)echo "<div><img width='16' height='16' src='images/icons/convert.png' alt='o'> <a href='?collective=$ct[id]&flowerbed&convert=$count_rubies".csrf_q()."&once=$flowerConvertToken'>Обменять</a> <img width='16' height='16' src='images/icons/money.png' alt='o'> <span>".($count_rubies*10000)."</span> монет на <img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span>$count_rubies</span> рубинов.<br/></div>";
}
else
{
echo "<span>
<img width='16' height='16' src='images/icons/tick.png' alt='o'><span>".($mc['id']==$ct['id'] && $mcu['status']==1?"<a href='?collective=$ct[id]&flowerbed&buy'>":null)."<span>Развести Цветник</span>".($mc['id']==$ct['id'] && $mcu['status']==1?"</a>":null)."</span> <span class='minor'>(<span>Стоимость</span>: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>1 тыс.</span></span>)</span></span>";
}
}
echo "<div class='pt minor'>\n
Разводить Цветник может председатель колхоза за счет средств из колхозной кассы. Обменивать
рубины могут председатель и зампреды.</div>\n";
echo "</div>";
include_once 'inc/foot.php';
?>