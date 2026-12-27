<?php
declare(strict_types=1);
/**
 * @param array<string,mixed> $cfg
 * @param (callable(int): bool)|null $authorize
 * @return array{bool, int}
 */
function manual_clean(int $uid, array $cfg, int $time, ?callable $authorize=null): array
{
    $cellar=$cfg['cellar'];
    $pond=$cfg['pond'];
    $table=$cfg['table'];
    $suffix=$cfg['suffix'];
    $last=$pond ? '_f' : $suffix;
    $failure=[false,0];
    $result=db_tx(function () use ($uid,$cellar,$time,$table,$suffix,$pond,$last,$authorize,&$failure) {
        $columns=$pond ? '`level`, `time_cp`, `count_cp`' : '`time_cp`, `count_cp`, `rubies`';
        $user=db_row("SELECT $columns FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || ($authorize !== null && !$authorize((int)$user['count_cp']))) return false;
        if ($pond) {
            if ((int)$user['level'] < 30) return false;
            pond_fill_initial_locked($uid);
        }
        $cost=0;
        if ((int)$user['time_cp']>$time) {
            if ($cellar && $user['rubies']<0) return false;
            if (!$cellar) {
                $count=(int)$user['count_cp'];
                if ($count<0 || $count>intdiv(PHP_INT_MAX,10)) throw new \RuntimeException('Недопустимая стоимость очистки');
                $cost=$count*10;
            }
        }
        if ($cost>0 && !wallet_spend($uid,'rubies',$cost)) { $failure=[false,$cost]; return false; }
        $n=db_exec("UPDATE `$table` SET `id_plant$suffix` = 0, `cultivator$suffix` = '0', `time` = ? WHERE `id_user` = ?", [$time,$uid]);
        if ($n<0 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось очистить грядки');
        $n=db_exec("UPDATE `kolhoz_user` SET `last_plant$last` = 0, `last_soil$last` = 0, `count_cp` = `count_cp` + 1, `time_cp` = ? WHERE `id` = ?", [$time+86400,$uid]);
        if ($n!==1 || mysqli_warning_count($GLOBALS['db'])!==0) throw new \RuntimeException('Не удалось учесть очистку');
        return [true,$cost];
    });
    return $result === false ? $failure : $result;
}
