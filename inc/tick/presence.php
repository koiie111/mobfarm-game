<?php
declare(strict_types=1);

/** Обновляет присутствие не чаще минуты по актуальной строке игрока. */
function tick_presence(int $userId, int $lastSeen, int $time): void
{
    if ($time - $lastSeen >= 60) {
        db_exec('UPDATE `kolhoz_user` SET `time` = COALESCE(`time`, 0) + CASE WHEN ? - COALESCE(`date_last`, 0) < 120 THEN ? - COALESCE(`date_last`, 0) ELSE 0 END, `date_last` = ? WHERE `id` = ? AND COALESCE(`date_last`, 0) <= ?', [$time, $time, $time, $userId, $time - 60]);
    }
}

/** Убирает только пустые остатки текущего игрока. */
function tick_empty_warehouse(int $userId): void
{
    if (db_val('SELECT `id` FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `count` = 0 LIMIT 1', [$userId]) !== null) {
        db_exec('DELETE FROM `kolhoz_warehouse` WHERE `id_user` = ? AND `count` = 0', [$userId]);
    }
}
