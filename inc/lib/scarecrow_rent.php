<?php
declare(strict_types=1);

function scarecrow_rent(int $uid, int $option, int $now, ?callable $authorize = null): string
{
    $offers=[1=>['money',1000,1],2=>['rubies',1,1],3=>['rubies',3,5],4=>['rubies',10,24],5=>['rubies',22,72]];
    if (!isset($offers[$option])) return 'invalid';
    [$currency,$price,$hours]=$offers[$option];
    return db_tx(static function () use ($uid,$option,$now,$currency,$price,$hours,$authorize): string|false {
        $user=db_row('SELECT `scarecrow_time`, `scarecrow_day`, `pugach` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($option===1 && (int)$user['scarecrow_day'] >= $now) return 'cooldown';
        if (!wallet_spend($uid,$currency,$price)) return false;
        $expires=max($now,(int)$user['scarecrow_time'])+$hours*3600;
        $daySql=$option===1 ? ', `scarecrow_day` = ?' : '';
        $params=[$expires];
        if ($option===1) $params[]=$now+12*3600;
        $params[]=(int)$user['pugach']+$hours;
        $params[]=$uid;
        $changed=db_exec('UPDATE `kolhoz_user` SET `scarecrow_time` = ?'.$daySql.', `pugach` = ? WHERE `id` = ?',$params);
        if ($changed!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось продлить пугало');
        return 'ok';
    }) ?: 'funds';
}
