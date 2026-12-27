<?php
require_once 'inc/lib/mine_harvest.php';
require_once 'inc/lib/collective_gos.php';

if (isset($_GET['mymine'],$_GET['magnet']) && (int)$_GET['magnet']>0) {
    $uid=(int)$ku['id']; $mineId=(int)$_GET['magnet']; $token=$_GET['once'] ?? null;
    $collective=$mc ?? null; $order=$gos ?? [];
    $effects=array_intersect_key(get_defined_vars(),array_flip(['magnet_act','mine_act','mine_ps','burya_act','yastreb2_act']));
    $count=0;
    $worked=db_tx(function () use ($uid,$mineId,$token,$time,$collective,$order,$effects,&$count) {
        $user=db_row('SELECT `level` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user || !action_token_consume_tx($uid,'mine_magnet_single',$token)) return false;
        if ((int)$user['level']<9) return false;
        $mine=db_row('SELECT `id_plant2`, `time` FROM `kolhoz_mine` WHERE `id` = ? AND `id_user` = ? FOR UPDATE',[$mineId,$uid]);
        if (!$mine || (int)$mine['id_plant2']===0 || (int)$mine['time']>$time) return false;
        $plant=db_row('SELECT `id`,`count`,`time_soil2` FROM `kolhoz_quarry` WHERE `id` = ? FOR SHARE',[(int)$mine['id_plant2']]);
        if (!$plant) return false;
        $base=$plant['count'];
        $magnet=isset($effects['magnet_act']) ? floor(($base/100)*$effects['magnet_act']) : 0;
        $mining=isset($effects['mine_act']) ? (($base/100)*($effects['mine_ps'] ?? 0)) : 0;
        $storm=isset($effects['burya_act']) ? (($base/100)*300) : 0;
        $amount=floor($base+$magnet+$mining+$storm);
        if ($collective && (int)($order['id_plant2'] ?? 0)===(int)$plant['id'] && ($order['type'] ?? '')==='magnet') $amount*=2;
        $count=mine_harvest_count((string)$base,(float)$amount);
        if ($collective && (int)($order['id_plant2'] ?? 0)===(int)$plant['id']) {
            $harv=isset($effects['magnet_act']) ? $effects['magnet_act']/100 : 0;
            $hawk=isset($effects['yastreb2_act']) ? 3 : 0;
            $gosExp=$plant['time_soil2']+($plant['time_soil2']*$harv)+($plant['time_soil2']*$hawk);
            if (($order['type'] ?? '')==='magnet') $gosExp*=2;
            collective_gos_lock($uid,(int)$collective['id']);
            if (db_exec('INSERT INTO `kolhoz_collective_rating_gos` SET `id_user` = ?, `id_collective` = ?, `count` = ?, `time` = ?',[$uid,(int)$collective['id'],$gosExp,$time])!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось записать госзаказ');
        }
        mine_storage_credit($uid,(int)$plant['id'],$count);
        if ($count>0 && (db_exec('UPDATE `kolhoz_user` SET `sadovod` = `sadovod` + ? WHERE `id` = ?',[$count,$uid])!==1 || mysqli_warning_count($GLOBALS['db'])!==0)) throw new \RuntimeException('Не удалось учесть сбор');
        if (db_exec("UPDATE `kolhoz_mine` SET `id_plant2` = 0, `soil2` = '0', `bomb` = '0' WHERE `id` = ? AND `id_user` = ? AND `id_plant2` = ?",[$mineId,$uid,(int)$plant['id']])!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось завершить добычу');
        return true;
    });
    if (http_response_code()===409) exit;
    if ($worked) $_SESSION['magnet']=$count;
    header('Location:?mymine&'.passgen()); exit;
}
