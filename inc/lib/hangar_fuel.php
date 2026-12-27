<?php

declare(strict_types=1);

/** @return array{status:string,price:int} */
function hangar_fuel_refill(int $uid, int $ctid, int $heliId, mixed $token): array
{
    if ($uid <= 0 || $ctid <= 0 || $heliId <= 0) return ['status'=>'unavailable','price'=>0];
    $reason='unavailable'; $price=0;
    $result=db_tx(static function () use ($uid,$ctid,$heliId,$token,&$reason,&$price): bool {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        $ct=db_row('SELECT `id`, `money` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]);
        if ($ct === null) return false;
        $member=db_row('SELECT `status` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid,$ctid]);
        if ($member === null || (int)$member['status'] > 3) return false;
        $heli=db_row('SELECT `id`, `heli`, `gaz` FROM `kolhoz_collective_heli` WHERE `id` = ? AND `id_collective` = ? FOR UPDATE', [$heliId,$ctid]);
        if ($heli === null) return false;
        if (!action_token_consume_tx($uid, 'hangar_fuel:' . $ctid . ':' . $heliId, $token)) return false;
        $model=(int)$heli['heli'];
        if ($model === 0) return false;
        $maximum=$model === 3 ? 500 : ($model === 4 ? 2500 : 250);
        $fuel=$maximum-(int)$heli['gaz'];
        $price=$fuel*1000;
        if ($price > 0 && !ct_wallet_spend($ctid, 'money', $price)) { $reason='funds'; return false; }
        if ($price <= 0 && $ct['money'] < $price) { $reason='funds'; return false; }
        if (db_exec('UPDATE `kolhoz_collective_heli` SET `gaz` = ? WHERE `id` = ? AND `id_collective` = ? AND `gaz` = ? AND `heli` = ?', [$maximum,$heliId,$ctid,$heli['gaz'],$heli['heli']]) !== 1) return false;
        if ($price < 0) ct_wallet_add($ctid, 'money', -$price);
        return true;
    });
    return ['status'=>$result === true ? 'ok' : $reason,'price'=>$price];
}
