<?php
// DB-04.04: Опыт справочников; все найденные обработчики записывают целые значения.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') throw new RuntimeException('DB-04.04: Перед миграцией остановите запись и проверьте резервную копию.');
    $changes = [];
    foreach (['kolhoz_tree','kolhoz_pet'] as $table) {
        $meta = $db->execute_query('SELECT DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', [$table,'rating'])->fetch_assoc();
        if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar','text','decimal'], true)) throw new RuntimeException("DB-04.04: неподдерживаемый $table.rating");
        if ($meta['DATA_TYPE'] === 'decimal' && ($meta['COLUMN_TYPE'] !== 'decimal(65,0)' || $meta['IS_NULLABLE'] !== 'YES' || (string)$meta['COLUMN_DEFAULT'] !== '0')) throw new RuntimeException("DB-04.04: неожиданное определение $table.rating");
        foreach ($db->query("SELECT rating FROM `$table`") as $row) {
            $value = $row['rating'];
            if ($value === null || $value === '') continue;
            if (!preg_match('/^[+-]?[0-9]+$/D', $value) || strlen(ltrim(ltrim($value, '+-'), '0')) > 65) throw new RuntimeException("DB-04.04: недопустимое значение $table.rating; изменения не выполнены");
        }
        if ($meta['DATA_TYPE'] !== 'decimal') $changes[] = $table;
    }
    if (!$changes) return;
    $db->begin_transaction();
    try {
        foreach ($changes as $table) {
            $db->query("UPDATE `$table` SET rating='0' WHERE rating=''");
            if ($db->warning_count) throw new RuntimeException("DB-04.04: предупреждение при нормализации $table.rating");
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollback(); throw $e; }
    foreach ($changes as $table) {
        $db->query("ALTER TABLE `$table` MODIFY rating DECIMAL(65,0) NULL DEFAULT 0");
        if ($db->warning_count) throw new RuntimeException("DB-04.04: ALTER $table завершился с предупреждениями; перед повтором восстановите резервную копию");
    }
};
