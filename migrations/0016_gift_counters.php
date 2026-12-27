<?php
// DB-04.04: Счётчики, активные обработчики которых уже записывают целые значения.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') {
        throw new RuntimeException('DB-04.04: Перед миграцией остановите запись и проверьте резервную копию.');
    }
    $changes = [];
    foreach (['pod', 'podarok', 'timepodarok'] as $column) {
        $meta = $db->execute_query('SELECT DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', ['kolhoz_user', $column])->fetch_assoc();
        if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar', 'bigint'], true) || str_contains($meta['COLUMN_TYPE'], 'unsigned')) {
            throw new RuntimeException("DB-04.04: неподдерживаемый столбец kolhoz_user.$column");
        }
        foreach ($db->query("SELECT `$column` AS value FROM kolhoz_user") as $row) {
            $value = $row['value'];
            if ($value === null || ($value !== '' && !preg_match('/^[+-]?[0-9]+$/D', $value))) {
                throw new RuntimeException("DB-04.04: недопустимое значение kolhoz_user.$column; изменения не выполнены");
            }
            if ($value === '') continue;
            $negative = $value[0] === '-';
            $digits = ltrim(ltrim($value, '+-'), '0');
            $limit = $negative ? '9223372036854775808' : '9223372036854775807';
            if (strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0)) {
                throw new RuntimeException("DB-04.04: значение вне диапазона: kolhoz_user.$column; изменения не выполнены");
            }
        }
        if ($meta['DATA_TYPE'] === 'bigint' && ($meta['IS_NULLABLE'] !== 'NO' || (string)$meta['COLUMN_DEFAULT'] !== '0')) {
            throw new RuntimeException("DB-04.04: неожиданное существующее определение kolhoz_user.$column");
        }
        if ($meta['DATA_TYPE'] === 'varchar') $changes[] = $column;
    }
    if (!$changes) return;
    $db->begin_transaction();
    try {
        foreach ($changes as $column) {
            $db->query("UPDATE kolhoz_user SET `$column`='0' WHERE `$column`=''");
            if ($db->warning_count) throw new RuntimeException("DB-04.04: предупреждение при нормализации $column");
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollback(); throw $e; }
    $clauses = array_map(static fn(string $column): string => "MODIFY `$column` BIGINT NOT NULL DEFAULT 0", $changes);
    $db->query('ALTER TABLE kolhoz_user ' . implode(', ', $clauses));
    if ($db->warning_count) throw new RuntimeException('DB-04.04: ALTER завершился с предупреждениями; перед повтором восстановите резервную копию');
};
