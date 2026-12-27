<?php
declare(strict_types=1);
// DB-06: детали хранятся 90 дней; старые записи и итоги переносятся атомарно.
/** @return array{rating:int, cash:int} */
function compact_collective_history(mysqli $db, int $now): array
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if ($now < 90 * 86400) throw new InvalidArgumentException('Недопустимое время архивирования');
    foreach (['kolhoz_collective_rating','kolhoz_collective_cash','kolhoz_collective_rating_day','kolhoz_collective_cash_day'] as $table) {
        $engine = $db->execute_query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='BASE TABLE'", [$table])->fetch_row();
        if (!$engine || $engine[0] !== 'InnoDB') throw new RuntimeException("DB-06: $table должна быть InnoDB");
    }
    $database = (string)$db->query('SELECT DATABASE()')->fetch_row()[0];
    $lockName = 'db06:' . hash('sha256', $database);
    // В MySQL 8 имя блокировки ограничено 64 символами.
    $lockName = substr($lockName, 0, 64);
    if ((int)$db->execute_query('SELECT GET_LOCK(?,0)', [$lockName])->fetch_row()[0] !== 1) throw new RuntimeException('DB-06: архивирование уже выполняется');
    $cutoff = $now - 90 * 86400;
    $counts = [];
    try {
        foreach (['rating','cash'] as $kind) {
            $source = 'kolhoz_collective_' . $kind;
            $archive = $source . '_day';
            $typeFilter = $kind === 'cash' ? " AND type IN ('rubies','money')" : '';
            $typeColumn = $kind === 'cash' ? ',type' : '';
            $typeGroup = $kind === 'cash' ? ',type' : '';
            $db->begin_transaction();
            try {
                $eligible = "id_user IS NOT NULL AND id_collective IS NOT NULL AND time >= 0 AND time < $cutoff$typeFilter";
                // В транзакции не более 10000 подходящих событий; остальные останутся следующей пачке.
                $max = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM (SELECT id FROM `$source` WHERE $eligible ORDER BY id LIMIT 10000) AS batch")->fetch_row()[0];
                $where = "id <= $max AND $eligible";
                // Блокировки строк сохраняют значения групп до фиксации соответствующего DELETE.
                $locked = $db->query("SELECT id FROM `$source` WHERE $where FOR UPDATE", MYSQLI_USE_RESULT);
                while ($locked->fetch_row() !== null) { /* читаем без буферизации */ }
                $locked->free();
                $db->query("INSERT INTO `$archive` (id_user,id_collective$typeColumn,day,`count`)
                    SELECT incoming.* FROM (SELECT id_user,id_collective$typeColumn,FLOOR(time/86400) AS day,SUM(COALESCE(`count`,0)) AS total
                    FROM `$source` WHERE $where GROUP BY id_user,id_collective$typeGroup,FLOOR(time/86400)) AS incoming
                    ON DUPLICATE KEY UPDATE `count`=`$archive`.`count`+incoming.total");
                if (mysqli_warning_count($db)) throw new RuntimeException("DB-06: предупреждение при агрегации $source");
                $db->query("DELETE FROM `$source` WHERE $where");
                if (mysqli_warning_count($db)) throw new RuntimeException("DB-06: предупреждение при удалении $source");
                $counts[$kind] = $db->affected_rows;
                $db->commit();
            } catch (Throwable $e) { $db->rollback(); throw $e; }
        }
    } finally {
        $db->execute_query('SELECT RELEASE_LOCK(?)', [$lockName]);
    }
    return $counts;
}
