<?php
// DB-04.04: Идентификаторы и флаги чтения обращений и жалоб.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') {
        throw new RuntimeException('DB-04.04: Перед миграцией остановите запись и проверьте резервную копию.');
    }
    $targets = [
        'kolhoz_tikets' => [
            'id_user' => ['int', 'INT NOT NULL DEFAULT 0', false],
            'id_who' => ['int', 'INT NOT NULL DEFAULT 0', false],
            'read' => ['int', 'INT NOT NULL DEFAULT 0', false],
        ],
        'kolhoz_jalob' => [
            'id_user' => ['int', 'INT NOT NULL DEFAULT 0', false],
            'id_jalob' => ['int', 'INT NOT NULL DEFAULT 0', false],
            'id_who' => ['int', 'INT NOT NULL DEFAULT 0', false],
            'read' => ['int', 'INT NOT NULL DEFAULT 0', false],
        ],
    ];
    $changes = [];
    foreach ($targets as $table => $columns) foreach ($columns as $column => [$target, $definition, $nullable]) {
        $meta = $db->execute_query('SELECT DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', [$table, $column])->fetch_assoc();
        if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar', 'text', 'int'], true)) throw new RuntimeException("DB-04.04: неподдерживаемый $table.$column");
        if ($meta['DATA_TYPE'] === 'int' && ($meta['COLUMN_TYPE'] !== $target || ($meta['IS_NULLABLE'] === 'YES') !== $nullable || ($nullable ? $meta['COLUMN_DEFAULT'] !== null : (string)$meta['COLUMN_DEFAULT'] !== '0'))) {
            throw new RuntimeException("DB-04.04: неожиданное определение $table.$column");
        }
        foreach ($db->query("SELECT `$column` AS value FROM `$table`") as $row) {
            $value = $row['value'];
            if ($value === null) {
                if (!$nullable) throw new RuntimeException("DB-04.04: NULL в $table.$column; изменения не выполнены");
                continue;
            }
            if ($value === '') continue;
            if (!preg_match('/^[+-]?[0-9]+$/D', $value)) throw new RuntimeException("DB-04.04: недопустимое значение $table.$column; изменения не выполнены");
            $negative = $value[0] === '-';
            $digits = ltrim(ltrim($value, '+-'), '0');
            if ($digits === '') $negative = false;
            $limit = $target === 'int unsigned' ? '4294967295' : ($negative ? '2147483648' : '2147483647');
            if (($negative && $target === 'int unsigned') || strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0)) {
                throw new RuntimeException("DB-04.04: значение вне диапазона: $table.$column; изменения не выполнены");
            }
        }
        if (in_array($meta['DATA_TYPE'], ['varchar', 'text'], true)) $changes[$table][$column] = $definition;
    }
    if (!$changes) return;
    $db->begin_transaction();
    try {
        foreach ($changes as $table => $columns) foreach ($columns as $column => $_) {
            $db->query("UPDATE `$table` SET `$column`='0' WHERE `$column`=''");
            if ($db->warning_count) throw new RuntimeException("DB-04.04: предупреждение при нормализации $table.$column");
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollback(); throw $e; }
    foreach ($changes as $table => $columns) {
        $clauses = [];
        foreach ($columns as $column => $definition) $clauses[] = "MODIFY `$column` $definition";
        $db->query("ALTER TABLE `$table` " . implode(', ', $clauses));
        if ($db->warning_count) throw new RuntimeException("DB-04.04: ALTER $table завершился с предупреждениями; перед повтором восстановите резервную копию");
    }
};
