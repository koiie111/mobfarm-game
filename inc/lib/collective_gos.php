<?php

declare(strict_types=1);

/** Вызывается внутри транзакции после блокировки игрока. */
function collective_gos_lock(int $uid, int $ctid): void
{
    if ($uid <= 0 || $ctid <= 0 || db_tx_state()['depth'] === 0) throw new RuntimeException('Нет транзакции для госзаказа');
    if (db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]) === null
        || db_row('SELECT `id` FROM `kolhoz_collective_user` WHERE `id_user` = ? AND `id_collective` = ? LIMIT 1 FOR UPDATE', [$uid,$ctid]) === null) {
        throw new RuntimeException('Участие в колхозе изменилось');
    }
}
