<?php
declare(strict_types=1);

/** Один выбор может соответствовать нескольким строкам каталога заданий. */
function quest_reward(int $uid, int $plantId, bool $all, mixed $token): bool
{
    return db_tx(function () use ($uid, $plantId, $all, $token): bool {
        $user = db_row('SELECT `last_zadanie` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]);
        if (!$user || !action_token_consume_tx($uid, 'quest_reward:'.$plantId, $token)) return false;
        if ((int)$user['last_zadanie'] !== $plantId) return false;
        // Как и прежде, каталог не задаёт сортировку и может содержать несколько заданий на растение.
        $tasks = db_all('SELECT `id_plant`, `count`, `priz` FROM `zadaniy` WHERE `id_plant` = ?', [$plantId]);
        $claimed = false;
        foreach ($tasks as $task) {
            $stock = db_row("SELECT `id`, `count` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `id_plant` = ? AND `shop` <> '1' ORDER BY `id` LIMIT 1 FOR UPDATE", [$uid, $task['id_plant']]);
            if (!$stock || (int)db_val('SELECT CAST(? AS DECIMAL(65,0)) >= CAST(? AS DECIMAL(65,0))', [$stock['count'], $task['count']]) !== 1) continue;
            $reward = (string)$task['priz'];
            if ($all) {
                $reward = db_val('SELECT CAST(CAST(? AS DECIMAL(65,6)) * CAST(? AS DECIMAL(65,0)) / CAST(? AS DECIMAL(65,0)) AS CHAR)', [$reward, $stock['count'], $task['count']]);
                if ($reward === null || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось точно рассчитать награду задания');
            }
            if (wallet_decimal_string((string)$reward) !== '0') wallet_adjust($uid, 'rubies', (string)$reward);
            if ((string)$stock['count'] === (string)$task['count']) {
                $changed = db_exec('DELETE FROM `kolhoz_warehouse` WHERE `id` = ? AND `id_user` = ?', [(int)$stock['id'], $uid]);
            } elseif ($all) {
                $changed = db_exec('UPDATE `kolhoz_warehouse` SET `count` = 0 WHERE `id` = ? AND `id_user` = ?', [(int)$stock['id'], $uid]);
            } else {
                $changed = db_exec('UPDATE `kolhoz_warehouse` SET `count` = `count` - CAST(? AS DECIMAL(65,0)) WHERE `id` = ? AND `id_user` = ?', [$task['count'], (int)$stock['id'], $uid]);
            }
            if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new RuntimeException('Не удалось списать урожай задания');
            $claimed = true;
        }
        return $claimed;
    });
}
