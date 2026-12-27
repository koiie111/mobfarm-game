<?php

declare(strict_types=1);

/** Переводит прежнее округление часов в целое число минут ожидания. */
function helicopter_wait_minutes(int $users, int $type, int $machines): int
{
    if ($users < 0 || !in_array($type, [7, 9], true) || $machines < 1 || $machines > intdiv(PHP_INT_MAX, $type)) {
        throw new InvalidArgumentException('Некорректные параметры очереди вертолётов');
    }
    $rounded = round($users / ($type * $machines), 2);
    if (!is_finite($rounded) || $rounded > intdiv(PHP_INT_MAX, 60) - 1) {
        throw new OverflowException('Слишком большой срок ожидания');
    }
    [$hours, $fraction] = explode('.', number_format($rounded, 2, '.', ''));
    return (int)$hours * 60 + intdiv((int)$fraction * 3, 5);
}

/**
 * Аренда одной машины с проверкой актуальных игрока, колхоза и членства.
 * @param callable(): bool|null $claim Проверка одноразового действия внутри транзакции.
 */
function helicopter_rent(int $uid, int $ctid, int $heliId, int $now, ?callable $claim = null): bool
{
    if ($uid < 1 || $ctid < 1 || $heliId < 1 || $now < 0 || $now > PHP_INT_MAX - 3600) return false;
    return db_tx(static function () use ($uid, $ctid, $heliId, $now, $claim): bool {
        $user = db_row('SELECT `time_shmel`, `time_yastreb`, `time_drakon` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if ($user === null) return false;
        if (db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]) === null) return false;
        if (db_row('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid, $ctid]) === null) return false;
        $heli = db_row('SELECT `id`, `heli`, `gaz` FROM `kolhoz_collective_heli` WHERE `id` = ? AND `id_collective` = ? FOR UPDATE', [$heliId, $ctid]);
        if ($heli === null) return false;
        if ($claim !== null && !$claim()) return false;
        $model = (int)$heli['heli'];
        if ($model < 1 || $model > 4) return false;
        $fuel = $model === 4 ? 25 : 10;
        if ((int)$heli['gaz'] < $fuel) return false;
        $rental = db_row('SELECT `id`, `time` FROM `kolhoz_collective_ahlist` WHERE `id_user` = ? AND `heli` = ? LIMIT 1 FOR UPDATE', [$uid, $model]);
        if ($rental !== null && (int)$rental['time'] >= $now) return false;
        $users = (int)db_val('SELECT COUNT(`id`) FROM `kolhoz_collective_user` WHERE `id_collective` = ?', [$ctid]);
        $machines = (int)db_val('SELECT COUNT(*) FROM `kolhoz_collective_heli` WHERE `id_collective` = ? AND `heli` = ?', [$ctid, $model]);
        $minutes = helicopter_wait_minutes($users, $model === 4 ? 9 : 7, $machines);
        if ($minutes > intdiv(PHP_INT_MAX - $now, 60)) throw new OverflowException('Слишком большой срок ожидания');
        $deadline = $now + $minutes * 60;
        if ($rental === null) {
            if (db_exec('INSERT INTO `kolhoz_collective_ahlist` (`id_user`, `heli`, `time`) VALUES (?, ?, ?)', [$uid, $model, $deadline]) !== 1) return false;
        } elseif (db_exec('UPDATE `kolhoz_collective_ahlist` SET `time` = ? WHERE `id` = ?', [$deadline, (int)$rental['id']]) !== 1) return false;
        $columns = $model === 4 ? ['time_shmel', 'time_yastreb', 'time_drakon'] : [1 => 'time_shmel', 2 => 'time_yastreb', 3 => 'time_drakon'][$model];
        foreach ((array)$columns as $column) {
            $old = (int)$user[$column];
            if ($old > PHP_INT_MAX - 3600) throw new OverflowException('Слишком большой срок действия вертолёта');
            $value = max($old, $now) + 3600;
            if (db_exec("UPDATE `kolhoz_user` SET `$column` = ? WHERE `id` = ?", [$value, $uid]) !== 1) return false;
        }
        return db_exec('UPDATE `kolhoz_collective_heli` SET `gaz` = `gaz` - ? WHERE `id` = ? AND `id_collective` = ? AND `gaz` >= ?', [$fuel, $heliId, $ctid, $fuel]) === 1;
    }) === true;
}
