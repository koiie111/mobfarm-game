<?php
declare(strict_types=1);

/** Обновляет накопленное время дохода животных до конца кормления. */
function tick_pet_income(int $userId, int $time): void
{
    if (db_val('SELECT `id` FROM `kolhoz_petground` WHERE `id_user` = ? AND `id_pet` != 0 AND `last_rf` < ? LIMIT 1', [$userId, $time]) !== null) {
        db_exec('UPDATE `kolhoz_petground` SET `time_money2` = `time_money2` + GREATEST(0, LEAST(?, `time`) - `last_rf`), `last_rf` = ? WHERE `id_user` = ? AND `id_pet` != 0 AND `last_rf` < ?', [$time, $time, $userId, $time]);
    }
}

/** Обновляет накопленное время дохода деревьев до конца ухода. */
function tick_tree_income(int $userId, int $time): void
{
    if (db_val('SELECT `id` FROM `kolhoz_treeground` WHERE `id_user` = ? AND `id_pet` != 0 AND `last_rf` < ? LIMIT 1', [$userId, $time]) === null) return;
    db_exec('UPDATE `kolhoz_treeground` SET `time_money2` = `time_money2` + GREATEST(0, LEAST(?, `time`) - `last_rf`), `last_rf` = ? WHERE `id_user` = ? AND `id_pet` != 0 AND `last_rf` < ?', [$time, $time, $userId, $time]);
}
