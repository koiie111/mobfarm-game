<?php
// DB-04.04: Числовые уровни и целые пороги опыта с предварительной проверкой уникальности.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') throw new RuntimeException('DB-04.04: Перед миграцией остановите запись и проверьте резервную копию.');
    $targets = ['level'=>['int', 'INT NULL DEFAULT 0'], 'rating'=>['decimal(65,0)', 'DECIMAL(65,0) NULL DEFAULT 0']];
    $changes = [];
    foreach ($targets as $column => [$target,$definition]) {
        $meta = $db->execute_query('SELECT DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', ['kolhoz_level',$column])->fetch_assoc();
        if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar','int','decimal'], true)) throw new RuntimeException("DB-04.04: неподдерживаемый kolhoz_level.$column");
        if ($meta['DATA_TYPE'] !== 'varchar' && ($meta['COLUMN_TYPE'] !== $target || $meta['IS_NULLABLE'] !== 'YES' || (string)$meta['COLUMN_DEFAULT'] !== '0')) throw new RuntimeException("DB-04.04: неожиданное определение kolhoz_level.$column");
        foreach ($db->query("SELECT `$column` AS value FROM kolhoz_level") as $row) {
            $value = $row['value'];
            if ($value === null || $value === '') continue;
            if (!preg_match('/^[+-]?[0-9]+$/D', $value)) throw new RuntimeException("DB-04.04: недопустимое значение kolhoz_level.$column; изменения не выполнены");
            $negative = $value[0] === '-';
            $digits = ltrim(ltrim($value, '+-'), '0');
            $limit = $negative ? '2147483648' : '2147483647';
            if (($column === 'rating' && strlen($digits)>65) || ($column === 'level' && (strlen($digits)>10 || (strlen($digits)===10 && strcmp($digits,$limit)>0)))) throw new RuntimeException("DB-04.04: значение вне диапазона: kolhoz_level.$column; изменения не выполнены");
        }
        if ($meta['DATA_TYPE'] === 'varchar') $changes[$column] = $definition;
    }
    if (!$changes) return;
    if (isset($changes['level']) && $db->query("SELECT 1 FROM kolhoz_level WHERE level IS NOT NULL GROUP BY CASE WHEN level='' THEN 0 ELSE CAST(level AS SIGNED) END HAVING COUNT(*)>1 LIMIT 1")->num_rows > 0) {
        throw new RuntimeException('DB-04.04: дублирующийся номер уровня; изменения не выполнены');
    }
    $db->begin_transaction();
    try {
        foreach ($changes as $column => $_) {
            $db->query("UPDATE kolhoz_level SET `$column`='0' WHERE `$column`=''");
            if ($db->warning_count) throw new RuntimeException("DB-04.04: предупреждение при нормализации kolhoz_level.$column");
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollback(); throw $e; }
    $clauses = [];
    foreach ($changes as $column => $definition) $clauses[] = "MODIFY `$column` $definition";
    $db->query('ALTER TABLE kolhoz_level ' . implode(', ', $clauses));
    if ($db->warning_count) throw new RuntimeException('DB-04.04: ALTER kolhoz_level завершился с предупреждениями; перед повтором восстановите резервную копию');
};
