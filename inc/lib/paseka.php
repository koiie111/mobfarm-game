<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';
// Оплата и изменение состояния ульев сериализуются по игроку.
function paseka_pay(int $uid, int $time, mixed $token): bool
{
    return db_tx(function () use ($uid, $time, $token) {
        $user=db_row('SELECT `level`, `paseka_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid, 'paseka_pay', $token)) return false;
        if ((int)$user['level'] < 30 || !wallet_spend($uid, 'zkl', 3)) return false;
        $changed=db_exec('UPDATE `kolhoz_user` SET `paseka_time` = GREATEST(`paseka_time`, ?) + 259200 WHERE `id` = ?', [$time, $uid]);
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось оплатить пасеку');
        return true;
    });
}
function paseka_hive_action(int $uid, int $hiveId, string $action, int $time, mixed $token): bool
{
    return db_tx(function () use ($uid, $hiveId, $action, $time, $token) {
        $user=db_row('SELECT `level`, `paseka_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid, 'paseka_hive', $token)) return false;
        if ((int)$user['level'] < 30 || (int)$user['paseka_time'] <= $time) return false;
        $hive=db_row('SELECT `product`, `acceleration`, `start_time`, `end_time` FROM `kolhoz_paseka_belts` WHERE `id` = ? AND `id_user` = ? FOR UPDATE', [$hiveId, $uid]);
        if (!$hive) return false;
        if ($action === 'product') {
            if ((int)$hive['product'] === 1 || !wallet_spend($uid, 'rubies', 200)) return false;
            $changed=db_exec("UPDATE `kolhoz_paseka_belts` SET `product` = '1', `start_time` = ?, `end_time` = ? WHERE `id` = ? AND `id_user` = ?", [$time, $time+86400, $hiveId, $uid]);
        } elseif ($action === 'acceleration') {
            if ((int)$hive['product'] !== 1 || (int)$hive['acceleration'] === 1 || (int)$hive['end_time']-(int)$hive['acceleration']*21600 <= $time || (int)$hive['start_time']+480 >= $time || !wallet_spend($uid, 'rubies', 100)) return false;
            $changed=db_exec("UPDATE `kolhoz_paseka_belts` SET `acceleration` = '1' WHERE `id` = ? AND `id_user` = ?", [$hiveId, $uid]);
        } else throw new \InvalidArgumentException('Неизвестное действие пасеки');
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось изменить улей');
        return true;
    });
}
function paseka_buy_hive(int $uid, int $time, mixed $token): bool
{
    return db_tx(function () use ($uid, $time, $token) {
        $user=db_row('SELECT `level`, `paseka_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid, 'paseka_buy_hive', $token)) return false;
        if ((int)$user['level'] < 30 || (int)$user['paseka_time'] <= $time) return false;
        $count=(int)db_val('SELECT COUNT(*) FROM `kolhoz_paseka_belts` WHERE `id_user` = ?', [$uid]);
        if ($count >= 100 || !wallet_spend($uid, 'euro', (int)cp_belts($count))) return false;
        if (db_exec('INSERT INTO `kolhoz_paseka_belts` SET `id_user` = ?', [$uid]) !== 1) throw new \RuntimeException('Не удалось купить улей');
        return true;
    });
}
function paseka_ensure_hive(int $uid): void
{
    db_tx(function () use ($uid) {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) return false;
        if ((int)db_val('SELECT COUNT(*) FROM `kolhoz_paseka_belts` WHERE `id_user` = ?', [$uid]) === 0 && db_exec('INSERT INTO `kolhoz_paseka_belts` SET `id_user` = ?', [$uid]) !== 1) throw new \RuntimeException('Не удалось создать улей');
        return true;
    });
}
function paseka_extract_reward(bool $doubleDay): int
{
    return $doubleDay ? 200000000 : 100000000;
}
/** @param array<string,mixed> $effects */
function paseka_extract(int $uid, int $hiveId, int $time, bool $doubleDay, array $effects, mixed $token): bool
{
    return db_tx(function () use ($uid, $hiveId, $time, $doubleDay, $effects, $token) {
        $user=db_row('SELECT `level`, `paseka_time` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid, 'paseka_hive', $token)) return false;
        if ((int)$user['level'] < 30 || (int)$user['paseka_time'] <= $time) return false;
        $hive=db_row('SELECT `product`, `acceleration`, `end_time` FROM `kolhoz_paseka_belts` WHERE `id` = ? AND `id_user` = ? FOR UPDATE', [$hiveId, $uid]);
        if (!$hive || (int)$hive['product'] !== 1 || (int)$hive['end_time']-(int)$hive['acceleration']*21600 > $time) return false;
        $changed=db_exec('UPDATE `kolhoz_user` SET `med` = `med` + 1 WHERE `id` = ?', [$uid]);
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось начислить мёд');
        $reward=experience_universal('100000000', $effects, $doubleDay);
        wallet_adjust($uid, 'rating', $reward);
        $changed=db_exec("UPDATE `kolhoz_paseka_belts` SET `product` = '0', `acceleration` = '0', `start_time` = 0, `end_time` = 0, `results` = `results` + 1 WHERE `id` = ? AND `id_user` = ?", [$hiveId, $uid]);
        if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось завершить сбор мёда');
        update_mc($reward);
        return true;
    });
}
