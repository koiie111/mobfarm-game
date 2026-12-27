<?php
declare(strict_types=1);
function shop_upgrade(int $uid, string $column, int $expectedLevel, int $price, ?callable $authorize=null): bool
{
    $allowed=['flowerbed','inkubator','fooder2','conveyor2','sponder','incubator','catchfish','cultivator','cultivator2','seeder','seeder2','harvester','harvester2','irregate','soiler','conveyor','fooder','cultivator_sh','seeder_sh','harvester_sh','irregate_sh','soiler_sh','cultivator_f','seeder_f','harvester_f','irregate_f','soiler_f'];
    if (!in_array($column, $allowed, true) || $price < 0) throw new \InvalidArgumentException('Некорректное улучшение');
    return db_tx(function () use ($uid, $column, $expectedLevel, $price, $authorize) {
        $user=db_row("SELECT `$column`, `rubies` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || ($authorize!==null && !$authorize())) return false;
        if ((int)$user[$column] !== $expectedLevel) return false;
        if ($price > 0) {
            if (!wallet_spend($uid, 'rubies', $price)) return false;
        } elseif (str_starts_with(wallet_decimal_string((string)$user['rubies']), '-')) return false;
        $n=db_exec("UPDATE `kolhoz_user` SET `$column` = `$column` + 1 WHERE `id` = ? AND `$column` = ?", [$uid,$expectedLevel]);
        if ($n !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось улучшить технику');
        return true;
    });
}
function shop_hire(int $uid, string $role, int $worker, int $time, int $duration, int $price, ?callable $authorize=null): bool
{
    $types=['gardener'=>'garden_time', 'trofim'=>'trofim_time', 'workman'=>'workman_time'];
    if (!isset($types[$role]) || $worker <= 0 || $duration <= 0 || $price <= 0) throw new \InvalidArgumentException('Некорректный найм');
    $column=$types[$role];
    return db_tx(function () use ($uid, $role, $column, $worker, $time, $duration, $price, $authorize) {
        $user=db_row("SELECT `$role`, `$column` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE", [$uid]);
        if (!$user || ($authorize!==null && !$authorize())) return false;
        if (!wallet_spend($uid, 'rubies', $price)) return false;
        $start=(int)$user[$role] === $worker ? (int)$user[$column] : $time;
        $n=db_exec("UPDATE `kolhoz_user` SET `$role` = ?, `$column` = ? WHERE `id` = ?", [$worker,$start+$duration,$uid]);
        if ($n !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось нанять работника');
        return true;
    });
}
