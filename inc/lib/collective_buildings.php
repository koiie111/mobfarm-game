<?php

declare(strict_types=1);

/** @return array{price:int,rating:int}|null */
function collective_building_terms(string $building, int $level): ?array
{
    $terms = [
        'soil' => [10000, 5500, 7500000000, 100000, 20],
        'irrigate' => [10000, 5500, 7500000000, 1000000, 20],
        'school' => [7000, 3000, 5000000000, 1000000, 20],
        'vet' => [10000, 5500, 7500000000, 0, 20],
        'bank' => [10000, 5500, 7500000000, 0, 20],
        'lib' => [10000, 10000, 2500000000, 0, 1],
        'greenhouse' => [10000, 5500, 7500000000, 0, 20],
    ];
    if (!isset($terms[$building])) throw new InvalidArgumentException('Неизвестная постройка');
    [$firstPrice,$nextPrice,$firstRating,$nextRating,$limit]=$terms[$building];
    if ($level >= $limit || ($building === 'lib' && $level !== 0)) return null;
    return ['price'=>$level === 0 ? $firstPrice : $nextPrice, 'rating'=>$level === 0 ? $firstRating : $nextRating];
}

/** @return array{status:string,price:int} */
function collective_building_upgrade(int $uid, int $ctid, string $building, mixed $token): array
{
    // Проверяем whitelist до формирования SQL и открытия транзакции.
    collective_building_terms($building, 0);
    if ($uid <= 0 || $ctid <= 0) return ['status'=>'unavailable','price'=>0];
    $status='unavailable'; $price=0;
    $result=db_tx(static function () use ($uid,$ctid,$building,$token,&$status,&$price): bool {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        $ct=db_row("SELECT `id`, `$building` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE", [$ctid]);
        if ($ct === null) return false;
        $member=db_row('SELECT `status` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid,$ctid]);
        if ($member === null || (int)$member['status'] !== 1) return false;
        if (!action_token_consume_tx($uid, 'collective_building:' . $ctid . ':' . $building, $token)) return false;
        $level=(int)$ct[$building]; $terms=collective_building_terms($building, $level);
        if ($terms === null) return false;
        $price=$terms['price'];
        if (!ct_wallet_spend($ctid, 'rubies', $price)) { $status='funds'; return false; }
        if (db_exec("UPDATE `kolhoz_collective` SET `$building` = `$building` + 1 WHERE `id` = ? AND `$building` = ?", [$ctid,$level]) !== 1) return false;
        if ($terms['rating'] > 0) ct_wallet_add($ctid, 'rating', $terms['rating']);
        return true;
    });
    return ['status'=>$result === true ? 'ok' : $status,'price'=>$price];
}
