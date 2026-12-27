<?php

declare(strict_types=1);

/** Общее имя межпроцессной блокировки с архиватором DB-06. */
function collective_history_lock_name(string $database): string
{
    return substr('db06:' . hash('sha256', $database), 0, 64);
}

/** Сохраняет историческое обнуление сумм меньше единицы без float. */
function collective_clamp_total(string $value): string
{
    if (!preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/D', $value)) throw new RuntimeException('Некорректная сумма вклада');
    return ltrim(explode('.', $value, 2)[0], '0') === '' ? '0' : $value;
}

/**
 * Пересчитывает только состав, заблокированный по диапазону в REPEATABLE READ.
 * @return bool false при занятом архиваторе или неподдерживаемом контексте
 */
function collective_recalculate(int $ctid, int $time): bool
{
    if ($ctid <= 0 || $time < 0 || db_tx_state()['depth'] !== 0) return false;
    global $db;
    if (!$db instanceof mysqli) throw new RuntimeException('Нет соединения с базой данных');
    $isolation = db_val('SELECT @@transaction_isolation');
    if ($isolation !== 'REPEATABLE-READ') return false;
    $database = db_val('SELECT DATABASE()');
    if (!is_string($database) || $database === '') throw new RuntimeException('Не выбрана база данных');
    $lock = collective_history_lock_name($database);
    if ((int)db_val('SELECT GET_LOCK(?, 0)', [$lock]) !== 1) return false;
    try {
        return db_tx(static function () use ($ctid, $time, $db): bool {
            // Завершение госзаказа блокирует заказ перед CT и общим удалением журнала.
            db_all("SELECT `id` FROM `kolhoz_collective_gos` WHERE `active` = '1' ORDER BY `id` FOR UPDATE");
            if (db_row('SELECT `id` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]) === null) return false;
            // RR next-key lock также защищает диапазон от старого join без CT-lock.
            $members = db_all('SELECT `id`, `id_user` FROM `kolhoz_collective_user` FORCE INDEX (`id_collective`) WHERE `id_collective` = ? ORDER BY `id` FOR UPDATE', [$ctid]);
                foreach ($members as $member) {
                    $uid = (int)$member['id_user'];
                    $week = $time - 7 * 86400;
                    $totals = db_row("SELECT
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_cash` WHERE `id_user`=? AND `id_collective`=? AND `type`='money'),0) + COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_cash_day` WHERE `id_user`=? AND `id_collective`=? AND `type`='money'),0)) AS money,
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_cash` WHERE `id_user`=? AND `id_collective`=? AND `type`='rubies'),0) + COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_cash_day` WHERE `id_user`=? AND `id_collective`=? AND `type`='rubies'),0)) AS rubies,
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_cash` WHERE `id_user`=? AND `id_collective`=? AND `type`='rubies' AND `time`>?),0)) AS rubies_week,
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_rating` WHERE `id_user`=? AND `id_collective`=?),0) + COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_rating_day` WHERE `id_user`=? AND `id_collective`=?),0)) AS rating,
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_rating` WHERE `id_user`=? AND `id_collective`=? AND `time`>?),0)) AS rating_week,
                      GREATEST(0, COALESCE((SELECT SUM(`count`) FROM `kolhoz_collective_rating_gos` WHERE `id_user`=? AND `id_collective`=?),0)) AS rating_gos",
                      [$uid,$ctid,$uid,$ctid,$uid,$ctid,$uid,$ctid,$uid,$ctid,$week,$uid,$ctid,$uid,$ctid,$uid,$ctid,$week,$uid,$ctid]);
                    if ($totals === null || mysqli_warning_count($db) !== 0) throw new RuntimeException('Не удалось точно рассчитать вклад');
                    // Значения меньше единицы исторически отображались как ноль.
                    foreach ($totals as &$value) if (is_string($value)) $value = collective_clamp_total($value);
                    unset($value);
                    $values = array_values($totals);
                    foreach ($values as $value) if (!is_string($value)) throw new RuntimeException('Некорректная сумма вклада');
                    $technology = db_val('SELECT `tehnika` FROM `kolhoz_user` WHERE `id` = ?', [$uid]);
                    if ($technology === null) return false;
                    $new = [...$values, $technology];
                    $params = [...$new, (int)$member['id'], $ctid, ...$new];
                    db_exec('UPDATE `kolhoz_collective_user` SET `money`=?,`rubies`=?,`rubies_week`=?,`rating`=?,`rating_week`=?,`rating_gos`=?,`tehnika`=? WHERE `id`=? AND `id_collective`=? AND NOT (`money`<=>? AND `rubies`<=>? AND `rubies_week`<=>? AND `rating`<=>? AND `rating_week`<=>? AND `rating_gos`<=>? AND `tehnika`<=>?)', $params);
                }
                $sums = db_row("SELECT COALESCE((SELECT SUM(`rating_gos`) FROM `kolhoz_collective_user` WHERE `id_collective`=?),0) AS rating_gos,
                    COALESCE((SELECT SUM(`tehnika`) FROM `kolhoz_collective_user` WHERE `id_collective`=?),0) +
                    COALESCE((SELECT SUM(CASE WHEN `heli`='3' THEN 1000 WHEN `heli`='4' THEN 3000 ELSE 500 END) FROM `kolhoz_collective_heli` WHERE `id_collective`=? AND `heli`!='0'),0) AS technology", [$ctid,$ctid,$ctid]);
                if ($sums === null || mysqli_warning_count($db) !== 0) throw new RuntimeException('Не удалось точно рассчитать итоги колхоза');
                db_exec('UPDATE `kolhoz_collective` SET `rating_gos`=?, `tehnika`=GREATEST(COALESCE(`tehnika`,0), ?) WHERE `id`=?', [$sums['rating_gos'],$sums['technology'],$ctid]);
                return true;
        }) === true;
    } finally {
        db_val('SELECT RELEASE_LOCK(?)', [$lock]);
    }
}
