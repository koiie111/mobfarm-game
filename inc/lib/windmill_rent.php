<?php
declare(strict_types=1);

function windmill_rent(int $uid, int $option, int $now, ?callable $authorize = null): string
{
    $offers=[1=>['money',100000,1],2=>['rubies',3,1],3=>['rubies',9,5],4=>['rubies',30,24],5=>['rubies',66,72]];
    if (!isset($offers[$option])) return 'invalid';
    [$currency,$price,$hours]=$offers[$option];
    return db_tx(static function () use ($uid,$option,$now,$currency,$price,$hours,$authorize): string|false {
        $user=db_row('SELECT `vetriak_time`, `vetriak_day`, `pugach`, `botanik` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE',[$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if ($option===1 && (int)$user['vetriak_day'] >= $now) return 'cooldown';
        if (!wallet_spend($uid,$currency,$price)) return false;
        $expires=max($now,(int)$user['vetriak_time'])+$hours*3600;
        $daySql=$option===1 ? ', `vetriak_day` = ?' : '';
        $params=[$expires];
        if ($option===1) $params[]=$now+12*3600;
        $params[]=(int)$user['pugach']+($option===1 ? 1 : intdiv($hours,2));
        $params[]=(int)$user['botanik']+intdiv($hours,2);
        $params[]=$uid;
        $changed=db_exec('UPDATE `kolhoz_user` SET `vetriak_time` = ?'.$daySql.', `pugach` = ?, `botanik` = ? WHERE `id` = ?',$params);
        if ($changed!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new RuntimeException('Не удалось продлить ветряк');
        return 'ok';
    }) ?: 'funds';
}
