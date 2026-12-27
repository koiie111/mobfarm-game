<?php
declare(strict_types=1);

/** Атомарное продление гидропоники за рубины. */
function hydropinics_rent(int $uid, int $option, int $now, ?callable $authorize = null): bool
{
    $offers = [1 => [5, 5, 50], 2 => [10, 10, 100], 3 => [20, 20, 200], 4 => [30, 30, 300]];
    if (!isset($offers[$option])) return false;
    [$price, $hours, $increment] = $offers[$option];
    return db_tx(static function () use ($uid, $now, $price, $hours, $increment, $authorize): bool {
        $user = db_row('SELECT `hydropinics_time`, `hydropinics_type`, `botanik` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user) return false;
        if ($authorize !== null && !$authorize()) return false;
        if (!wallet_spend($uid, 'rubies', $price)) return false;
        $active = (int)$user['hydropinics_time'] > $now;
        $currentType = $active ? (int)$user['hydropinics_type'] : 0;
        $newType = $active ? min($currentType + $increment, max(300, $currentType)) : $increment;
        $expires = max($now, (int)$user['hydropinics_time']) + $hours * 3600;
        $changed = db_exec('UPDATE `kolhoz_user` SET `hydropinics_time` = ?, `hydropinics_type` = ?, `botanik` = ? WHERE `id` = ?', [$expires, $newType, (int)$user['botanik'] + $hours, $uid]);
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось продлить гидропонику');
        return true;
    });
}
