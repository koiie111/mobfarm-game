<?php
// DB-04.04: Целые счётчики, ранее хранившиеся строками до32 символов.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') {
        throw new RuntimeException('DB-04.04: Перед миграцией остановите запись и проверьте резервную копию.');
    }
    $columns = ['arena1','arena2','arena3','arena4','arena5','arena_win','arena2max',
        'puly','pulym','cherv','drot','house','board','brick','nail','voilok','lab_m','lab_o','lab_t'];
    $changes = [];
    foreach ($columns as $column) {
        $meta = $db->execute_query('SELECT DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', ['kolhoz_user', $column])->fetch_assoc();
        if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar','decimal'], true)) throw new RuntimeException("DB-04.04: неподдерживаемый kolhoz_user.$column");
        if ($meta['DATA_TYPE'] === 'decimal' && ($meta['COLUMN_TYPE'] !== 'decimal(65,0)' || $meta['IS_NULLABLE'] !== 'NO' || (string)$meta['COLUMN_DEFAULT'] !== '0')) {
            throw new RuntimeException("DB-04.04: неожиданное определение kolhoz_user.$column");
        }
        foreach ($db->query("SELECT `$column` AS value FROM kolhoz_user") as $row) {
            $value = $row['value'];
            if ($value === null || ($value !== '' && !preg_match('/^[+-]?[0-9]+$/D', $value))) {
                throw new RuntimeException("DB-04.04: недопустимое значение kolhoz_user.$column; изменения не выполнены");
            }
            if (strlen(ltrim(ltrim((string)$value, '+-'), '0')) > 65) {
                throw new RuntimeException("DB-04.04: значение вне диапазона: kolhoz_user.$column; изменения не выполнены");
            }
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
    $clauses = array_map(static fn(string $column): string => "MODIFY `$column` DECIMAL(65,0) NOT NULL DEFAULT 0", $changes);
    $db->query('ALTER TABLE kolhoz_user ' . implode(', ', $clauses));
    if ($db->warning_count) throw new RuntimeException('DB-04.04: ALTER завершился с предупреждениями; перед повтором восстановите резервную копию');
};
