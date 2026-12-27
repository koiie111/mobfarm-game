<?php
require_once 'inc/lib/mine_harvest.php';
require_once 'inc/lib/collective_gos.php';
if (isset($_GET['mymine'],$_GET['magnet_all']))
{
$uid=(int)$ku['id']; $ohv=0; $collective=$mc ?? null;
$token=$_GET['once'] ?? null; $expectedSkill=(int)($GLOBALS['ku']['magnet'] ?? 0);
$mineBoost=isset($mine_act) ? ($mine_ps ?? 0) : 0;
$magnetBoost=isset($magnet_act) ? $magnet_act : 0;
$buryaBoost=isset($burya_act);
$hawkBoost=isset($yastreb2_act);
$worked=db_tx(function () use ($uid, $time, $gos, $collective, $mineBoost, $magnetBoost, $buryaBoost, $hawkBoost, $token, $expectedSkill, &$ohv) {
    $player=db_row('SELECT `level`, `magnet` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if (!$player || !action_token_consume_tx($uid, 'mine_magnet_all', $token)) return false;
    if ((int)$player['level'] < 9 || $expectedSkill <= 0 || (int)$player['magnet'] !== $expectedSkill) return false;
    $mines=db_all('SELECT `id`, `id_plant2` FROM `kolhoz_mine` WHERE `id_user` = ? AND `time` <= ? AND `id_plant2` != 0 ORDER BY `id` FOR UPDATE', [$uid,$time]);
    if (!$mines) return false;
    foreach ($mines as $mine) {
        $plant2=db_row('SELECT * FROM `kolhoz_quarry` WHERE `id` = ?', [(int)$mine['id_plant2']]);
        if (!$plant2) throw new \RuntimeException('Не найдено сырьё шахты');
        if ($collective && isset($gos['id_plant2']) && (int)$plant2['id']===(int)$gos['id_plant2']) {
            $harv=$magnetBoost/100; $hawk=$hawkBoost?3:0;
            $exp=$plant2['time_soil2']+($plant2['time_soil2']*$harv)+($plant2['time_soil2']*$hawk);
            if (($gos['type'] ?? '')==='harvest2') $exp=$exp*2;
            collective_gos_lock($uid, (int)$collective['id']);
            if (db_exec('INSERT INTO `kolhoz_collective_rating_gos` SET `id_user` = ?, `id_collective` = ?, `count` = ?, `time` = ?', [$uid,(int)$collective['id'],$exp,$time])!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать госзаказ');
        }
        $base=$plant2['count'];
        $count=floor($base+floor(($base/100)*$magnetBoost)+($buryaBoost?(($base/100)*300):0)+(($base/100)*$mineBoost));
        $count=mine_harvest_count((string)$base,(float)$count);
        if ($count>PHP_INT_MAX-$ohv) throw new \RuntimeException('Недопустимый общий объём добычи');
        mine_storage_credit($uid,(int)$plant2['id'],$count);
        $n=db_exec("UPDATE `kolhoz_mine` SET `id_plant2` = 0, `soil2` = '0', `bomb` = '0' WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = ?", [(int)$mine['id'],$uid,(int)$plant2['id']]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось завершить добычу');
        $ohv+=$count;
    }
    $n=db_exec('UPDATE `kolhoz_user` SET `cook_mas` = `cook_mas` + ?, `energi` = `energi` - CAST(? AS DECIMAL(65,2)) WHERE `id` = ?', [$ohv,'0.20',$uid]);
    if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось сохранить итог добычи');
    return true;
});
if (http_response_code() === 409) exit;
if ($worked) $_SESSION['harvest1']=$ohv;
header("Location:?mymine&".passgen());
exit;
}
?>