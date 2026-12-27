<?php
// DB-11.11: таймеры существующего розыгрыша; никаких начислений миграция не делает.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('DB-11.11: требуется таблица kolhoz_user InnoDB.');
        }
        $rows = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME IN ('time_shmel_lottery','scarecrow_time_lottery','lot_time2')")->fetch_all(MYSQLI_ASSOC);
        $known = array_column($rows, null, 'COLUMN_NAME');
        $add = [];
        foreach (['time_shmel_lottery', 'scarecrow_time_lottery', 'lot_time2'] as $name) {
            if (!isset($known[$name])) {
                $add[] = "ADD COLUMN `$name` BIGINT UNSIGNED NOT NULL DEFAULT 0";
                continue;
            }
            $column = $known[$name];
            if ($column['COLUMN_TYPE'] !== 'bigint unsigned' || $column['IS_NULLABLE'] !== 'NO' || (string)$column['COLUMN_DEFAULT'] !== '0' || $column['EXTRA'] !== '' || $column['GENERATION_EXPRESSION'] !== '') {
                throw new RuntimeException("DB-11.11: несовместимое поле kolhoz_user.$name; данные не изменены.");
            }
        }
        if ($add) {
            $db->query('ALTER TABLE kolhoz_user ' . implode(', ', $add));
            if ($db->warning_count) throw new RuntimeException('DB-11.11: предупреждение ALTER; восстановите резервную копию до повторного запуска.');
        }
    } finally {
        mysqli_report($previousMode);
    }
};
