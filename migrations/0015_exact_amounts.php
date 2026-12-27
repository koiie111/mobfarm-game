<?php
// DB-04: Точный перенос балансов. Перед запуском остановите запись и проверьте резервную копию.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED') !== '1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED') !== '1') {
        throw new RuntimeException('DB-04: Остановите запись и проверьте резервную копию; задайте MIGRATION_NUMERIC_WRITES_STOPPED=1 и MIGRATION_NUMERIC_BACKUP_VERIFIED=1.');
    }
    // Раскрываем научную запись строками; слишком большую степень отклоняем до выделения памяти.
    $normalize = static function (string $value, int $scale): string {
        if ($value === '') return '0';
        if (strlen($value) > 256 || !preg_match('/^([+-]?)(?:(\d+)(?:\.(\d*))?|\.(\d+))(?:[eE]([+-]?\d+))?$/D', $value, $m)) {
            throw new RuntimeException('Недопустимая числовая запись');
        }
        $expText = $m[5] ?? '0';
        if (strlen(ltrim($expText, '+-0')) > 3) throw new RuntimeException('Степень вне допустимого диапазона');
        $exp = (int)$expText;
        if (abs($exp) > 256) throw new RuntimeException('Степень вне допустимого диапазона');
        $whole = $m[2] ?? '';
        $fraction = ($whole === '') ? ($m[4] ?? '') : ($m[3] ?? '');
        $digits = $whole . $fraction;
        $point = strlen($whole) + $exp;
        if ($point <= 0) { $integer = '0'; $decimal = str_repeat('0', -$point) . $digits; }
        elseif ($point >= strlen($digits)) { $integer = $digits . str_repeat('0', $point - strlen($digits)); $decimal = ''; }
        else { $integer = substr($digits, 0, $point); $decimal = substr($digits, $point); }
        $integer = ltrim($integer, '0');
        if ($integer === '') $integer = '0';
        $decimal = rtrim($decimal, '0');
        if (strlen($integer) > 65 - $scale || strlen($decimal) > $scale) throw new RuntimeException('Точность вне допустимого диапазона');
        return (($m[1] === '-' && ($integer !== '0' || $decimal !== '')) ? '-' : '') . $integer . ($decimal === '' ? '' : '.' . $decimal);
    };
    $targets = ['kolhoz_user' => ['money'=>6, 'rubies'=>6, 'rating'=>6, 'euro'=>0, 'zkl'=>0, 'almaz'=>0]];
    foreach (['kolhoz_collective', 'kolhoz_collective_user'] as $table) {
        $rows = $db->execute_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND (DATA_TYPE='bigint' OR (DATA_TYPE='decimal' AND NUMERIC_PRECISION=65 AND NUMERIC_SCALE=0))", [$table]);
        foreach ($rows as $row) $targets[$table][$row['COLUMN_NAME']] = 0;
        if (empty($targets[$table])) throw new RuntimeException("DB-04: не найдены ресурсы колхоза в $table");
    }
    $plans = [];
    foreach ($targets as $table => $columns) {
        foreach ($columns as $column => $scale) {
            $meta = $db->execute_query('SELECT DATA_TYPE,NUMERIC_PRECISION,NUMERIC_SCALE,IS_NULLABLE,COLUMN_DEFAULT,CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', [$table, $column])->fetch_assoc();
            if (!$meta || !in_array($meta['DATA_TYPE'], ['varchar','char','tinyint','smallint','mediumint','int','bigint','decimal'], true)) throw new RuntimeException("DB-04: неподдерживаемый столбец $table.$column");
            $rows = $db->query("SELECT id, `$column` AS value FROM `$table`");
            foreach ($rows as $row) {
                if ($row['value'] === null) throw new RuntimeException("DB-04: NULL в $table.$column; проверьте перед миграцией");
                try { $canonical = $normalize((string)$row['value'], $scale); }
                catch (RuntimeException $e) { throw new RuntimeException("DB-04: недопустимое значение в $table.$column; изменения не выполнены", 0, $e); }
                if (in_array($meta['DATA_TYPE'], ['varchar','char'], true) && $canonical !== $row['value']) {
                    if (strlen($canonical) > (int)$meta['CHARACTER_MAXIMUM_LENGTH']) throw new RuntimeException("DB-04: нормализованное значение не помещается в $table.$column; изменения не выполнены");
                    $plans[$table][$column][] = [$canonical, $row['id']];
                }
            }
            $definitions[$table][$column] = "DECIMAL(65,$scale) NOT NULL DEFAULT 0";
        }
    }
    $logs = [];
    foreach (['one_value','two_value'] as $column) {
        $meta = $db->execute_query('SELECT DATA_TYPE,CHARACTER_MAXIMUM_LENGTH,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', ['admin_mod_log', $column])->fetch_assoc();
        if (!$meta || $meta['DATA_TYPE'] !== 'varchar' || (int)$meta['CHARACTER_MAXIMUM_LENGTH'] > 80) throw new RuntimeException("DB-04: неподдерживаемый admin_mod_log.$column");
        if ((int)$meta['CHARACTER_MAXIMUM_LENGTH'] < 80) {
            $null = $meta['IS_NULLABLE'] === 'YES' ? 'NULL' : 'NOT NULL';
            $default = $meta['COLUMN_DEFAULT'] === null ? ($null === 'NULL' ? ' DEFAULT NULL' : '') : " DEFAULT '" . $db->real_escape_string($meta['COLUMN_DEFAULT']) . "'";
            $logs[] = "MODIFY `$column` VARCHAR(80) $null$default";
        }
    }
    $db->begin_transaction();
    try {
        foreach ($plans as $table => $columns) foreach ($columns as $column => $updates) foreach ($updates as [$value, $id]) {
            $db->execute_query("UPDATE `$table` SET `$column`=? WHERE id=?", [$value, $id]);
            if ($db->warning_count) throw new RuntimeException("DB-04: предупреждение нормализации $table.$column");
        }
        $db->commit();
    } catch (Throwable $e) { $db->rollback(); throw $e; }
    foreach ($definitions as $table => $columns) {
        $changes = [];
        foreach ($columns as $column => $definition) $changes[] = "MODIFY `$column` $definition";
        $db->query("ALTER TABLE `$table` " . implode(', ', $changes));
        if ($db->warning_count) throw new RuntimeException("DB-04: ALTER $table завершился с предупреждениями; перед повтором восстановите резервную копию");
    }
    if ($logs) {
        $db->query('ALTER TABLE admin_mod_log ' . implode(', ', $logs));
        if ($db->warning_count) throw new RuntimeException('DB-04: admin_mod_log ALTER завершился с предупреждениями; перед повтором восстановите резервную копию');
    }
};
