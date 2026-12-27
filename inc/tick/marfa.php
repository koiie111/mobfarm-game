<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/manual_pet_food.php';

/** Выполняет работу Марфы и возвращает сообщения для сессии.
 * @param array<array-key,mixed> $ku
 * @param array<string,mixed> $effects
 * @param array<array-key,mixed>|null $collective
 * @param array<array-key,mixed>|null $member
 * @return array<string,mixed>
 */
function tick_marfa(array &$ku, int $time, array $effects, ?array &$collective, ?array &$member, \mysqli $connection): array
{
    $notices = [];
    $sc_act = $effects['sc_act'] ?? null;
    $vetruk = $effects['vetruk'] ?? null;
    $drakon_act = $effects['drakon_act'] ?? null;
    $fooder_act = $effects['fooder_act'] ?? null;
    $school_act = $effects['school_act'] ?? null;
    $vet_act = $effects['vet_act'] ?? null;
    $vet_ps_r = $effects['vet_ps_r'] ?? null;
    $lib_act = $effects['lib_act'] ?? null;
    $shmel_act = $effects['shmel_act'] ?? null;
    $dexp = $effects['dexp'] ?? null;
    $conveyor_act = $effects['conveyor_act'] ?? null;
    $vet_ps_m = $effects['vet_ps_m'] ?? null;
if($ku['workman_time']<=$time){
if ((int)$ku['workman'] !== 0 || (int)$ku['workman_time'] !== 0) {
    db_exec("UPDATE `kolhoz_user` SET `workman` = '0', `workman_time` = '0' WHERE `id` = ? AND (`workman_time` = '' OR CAST(`workman_time` AS DECIMAL(65,0)) <= ?) AND (`workman` <> '0' OR `workman_time` <> '0')", [(int)$ku['id'], $time]);
}}else{
if($ku['workman']==1){$wk_marfa_food=1;$namey='Марфа';$wk_marfa_money=1;}
}

if(isset($wk_marfa_food) AND db_result(db_query("SELECT COUNT(*) FROM `kolhoz_petground` WHERE `id_user` = '$ku[id]' AND `id_pet` != '0'"),0)!=0 && $ku['fooder']>0)
{
$uid=(int)$ku['id'];
$orat=db_tx(function () use ($uid, $time, $effects, $connection, &$notices, &$collective, &$member) {
    $sc_act = $effects['sc_act'] ?? null;
    $vetruk = $effects['vetruk'] ?? null;
    $drakon_act = $effects['drakon_act'] ?? null;
    $fooder_act = $effects['fooder_act'] ?? null;
    $school_act = $effects['school_act'] ?? null;
    $vet_act = $effects['vet_act'] ?? null;
    $vet_ps_r = $effects['vet_ps_r'] ?? null;
    $lib_act = $effects['lib_act'] ?? null;
    $shmel_act = $effects['shmel_act'] ?? null;
    $dexp = $effects['dexp'] ?? null;
    $user=db_row('SELECT `workman`,`workman_time`,`fooder` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
    if (!$user || (int)$user['workman']!==1 || (int)$user['workman_time']<=$time || (int)$user['fooder']<=0) return 0;
    $grounds=db_run('SELECT * FROM `kolhoz_petground` WHERE `id_user` = ? AND `id_pet` != 0 ORDER BY `id` FOR UPDATE', [$uid]);
    if (!($grounds instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать загоны');
    $total='0';
    while ($post=db_fetch_assoc($grounds)) {
        $max_time=$time+($post['level']*(3600*4));
        $pet=db_row('SELECT `rating` FROM `kolhoz_pet` WHERE `id` = ?', [(int)$post['id_pet']]);
        if (!$pet) throw new \RuntimeException('Не найдено животное');
        for ($kp=1;$kp<=20;$kp++) {
            $mezh_time=$max_time-$post['time'];
            if ($mezh_time<4*3600) continue;
            $previous=(int)$post['time'];
            $korm_time=($post['time']<=$time?$time+(4*3600):$post['time']+(4*3600));
            if ($korm_time>$max_time) $korm_time=$max_time;
            $post['time']=$korm_time;
            $stock=db_run('SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `count` >= 3 ORDER BY `id` LIMIT 1 FOR UPDATE', [$uid]);
            if (!($stock instanceof \mysqli_result)) throw new \RuntimeException('Не удалось прочитать корм');
            $wh=db_fetch_assoc($stock);
            if (!$wh) {
                if ($total>0) $notices['rating']=$total;
                collective_rating_credit_context($total, $uid, $collective, $member, $time);
                $notices['err']=1;
                continue;
            }
$rat=manual_pet_food_rating($pet['rating'], $effects);
            $n=db_exec('UPDATE `kolhoz_petground` SET `time` = ? WHERE `id` = ? AND `id_user` = ? AND `time` = ?', [$korm_time,(int)$post['id'],$uid,$previous]);
            if ($n!==1 || mysqli_warning_count($connection)!==0) throw new \RuntimeException('Не удалось накормить загон');
            $n=db_exec('UPDATE `kolhoz_warehouse` SET `count` = `count` - 3 WHERE `id` = ? AND `id_user` = ? AND `count` >= 3', [(int)$wh['id'],$uid]);
            if ($n!==1 || mysqli_warning_count($connection)!==0) throw new \RuntimeException('Не удалось списать корм');
            $n=db_exec('UPDATE `kolhoz_user` SET `kormer` = `kormer` + 1 WHERE `id` = ?', [$uid]);
            if ($n!==1 || mysqli_warning_count($connection)!==0) throw new \RuntimeException('Не удалось учесть кормление');
            $total=experience_add($total,$rat);
        }
    }
    if ($total!=0) wallet_adjust($uid, 'rating', $total);
    collective_rating_credit_context($total, $uid, $collective, $member, $time);
    return $total;
});
$notices['rating']=$orat;
$ku['kormer']=db_val('SELECT `kormer` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
}



if(isset($wk_marfa_money) && $ku['conveyor']>0)
{
$count=1;
if(isset($conveyor_act))$count+=$conveyor_act/100;
if(isset($vet_act))$count+=$vet_ps_m/100;

db_tx(static function () use ($ku, $time, $count, $collective): bool {
    $user=db_row('SELECT `workman`, `workman_time`, `conveyor` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [(int)$ku['id']]);
    if (!$user || (int)$user['workman']!==1 || (int)$user['workman_time']<=$time || (int)$user['conveyor']<=0) return false;
    $grounds=db_all('SELECT `id`, `id_pet`, `time_money2` FROM `kolhoz_petground` WHERE `id_user` = ? AND `id_pet` != 0 AND `time_money2` >= 14400 ORDER BY `id` FOR UPDATE', [$ku['id']]);
    $money2=0;
    foreach($grounds as $post) {
        $pet=db_row('SELECT `money` FROM `kolhoz_pet` WHERE `id` = ?', [$post['id_pet']]);
        if($pet === null) continue;
        $d_money=floor($post['time_money2']/14400);
        $nt=$post['time_money2']-$d_money*14400;
        if(db_exec('UPDATE `kolhoz_petground` SET `time_money` = ?, `time_money2` = ?, `last_rf` = ? WHERE `id` = ? AND `id_user` = ?', [$time, $nt, $time, $post['id'], $ku['id']]) !== 1) return false;
        $money2+=$count*$pet['money']*$d_money;
    }
    $tax=$collective !== null && $collective['nalog']>0 ? (int)floor($money2/100*$collective['nalog']) : 0;
    if($money2>0) {
        wallet_adjust((int)$ku['id'], 'money', $money2-$tax);
        if($tax>0) ct_wallet_add((int)$collective['id'], 'money', $tax);
    }
    return db_exec('UPDATE `kolhoz_user` SET `umoney` = ? WHERE `id` = ?', [$money2, $ku['id']]) >= 0;
});
}

    return $notices;
}
