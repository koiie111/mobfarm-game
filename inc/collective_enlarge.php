<?php
if (!isset($ct['id'], $ku['id'])) { http_response_code(403); return; }
require_once __DIR__.'/lib/collective_council.php';
$uid = (int)($ku['id'] ?? 0);

$array_enls=array('1' => '600', '3' => '1500', '10' => '4000');
if($mcu['status']==1 && isset($_GET['enlarge']) && isset($array_enls[intval($_GET['enlarge'])]))
{
$cena=$array_enls[intval($_GET['enlarge'])];
if(isset($_GET['ok']) || $mc['rubies']>=$cena)
{
if(isset($_GET['ok']))
{
csrf_check();
$places = intval($_GET['enlarge']);
$expanded=db_tx(static function () use ($uid, $mc, $places, $cena): bool {
    if (!collective_council_authorize($uid, (int)$mc['id'], 'enlarge:'.$places, $_GET['once'] ?? null, true)) return false;
    if (!ct_wallet_spend((int)$mc['id'], 'rubies', (int)$cena)) return false;
    return db_exec('UPDATE `kolhoz_collective` SET `users_add` = `users_add` + ? WHERE `id` = ?', [$places, (int)$mc['id']]) === 1;
});
if (http_response_code() === 409) exit;
if ($expanded) { header("Location:?collective=$ct[id]"); exit; }
else { ct_wallet_sync_snapshot((int)$mc['id'], 'rubies'); no_rubies_ct(max(0, $cena-$mc['rubies'])); }
}
$once = action_token_issue($uid, "council:$ct[id]:enlarge:".intval($_GET['enlarge']));
podtv("?collective=$ct[id]&selsovet&enlarge=".intval($_GET['enlarge'])."&ok".csrf_q()."&once=".$once,"?collective=$ct[id]&selsovet&enlarge");
include_once 'inc/foot.php';
}
else no_rubies_ct($cena-$mc['rubies']);
}
echo "<div class='event'><h1><a href='?collective=$ct[id]'>".hsc($ct['name'])."</a> / Расширение колхоза</h1></div>";
echo '<div class="content">
<div class="content block">';
echo "<div>В вашем колхозе количество мест может быть увеличено на</div>";
echo "<ul>";
foreach($array_enls AS $key => $value)
{
echo "<li><img width='16' height='16' src='images/icons/tick.png' alt='o'> ".($mcu['status']==1?"<a href='?collective=$ct[id]&selsovet&enlarge=$key'>":"<span>")."$key".($mcu['status']==1?"</a>":"</span>")." (цена: <span><img width='16' height='16' src='images/icons/ruby.png' alt='o'> <span class='title'>$value</span></span>)</li>";
}
echo "</ul>";
echo '<div class="pt minor">Расширять колхоз могут только председатели колхоза за счет средств из колхозной кассы.</div>';
echo "</div>";
include_once 'inc/foot.php';
?>
