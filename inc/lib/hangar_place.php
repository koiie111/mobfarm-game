<?php

declare(strict_types=1);

/** Создаёт площадку только для актуального председателя и одного подтверждения. */
function hangar_place_buy(int $uid, int $ctid, int $time, mixed $token): string
{
    if ($uid <= 0 || $ctid <= 0 || $time < 0) return 'unavailable';
    $reason='unavailable';
    $result=db_tx(static function () use ($uid,$ctid,$time,$token,&$reason): bool {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        if (db_val('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]) === null) return false;
        if (db_val("SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? AND `status` = '1' LIMIT 1 FOR UPDATE", [$uid,$ctid]) === null) return false;
        if (!action_token_consume_tx($uid, 'hangar_place:' . $ctid, $token)) return false;
        if (!ct_wallet_spend($ctid, 'money', 1000000)) { $reason='funds'; return false; }
        return db_exec("INSERT INTO `kolhoz_collective_heli` (`id_collective`, `id_user`, `time`, `heli`) VALUES (?, ?, ?, '0')", [$ctid,$uid,$time]) === 1;
    });
    return $result === true ? 'ok' : $reason;
}
