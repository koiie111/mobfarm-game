<?php
// DB-11.08: счётчик зонтиков, используемый существующим начислением.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') throw new RuntimeException('DB-11.08: требуется таблица kolhoz_user InnoDB.');
        $column = $db->query("SELECT COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='zont'")->fetch_assoc();
        if ($column !== null) {
            if ($column['COLUMN_TYPE'] !== 'decimal(65,0)' || $column['IS_NULLABLE'] !== 'NO' || (string)$column['COLUMN_DEFAULT'] !== '0' || $column['EXTRA'] !== '' || $column['GENERATION_EXPRESSION'] !== '') {
                throw new RuntimeException('DB-11.08: несовместимое поле kolhoz_user.zont; данные не изменены.');
            }
            return;
        }
        $db->query('ALTER TABLE kolhoz_user ADD COLUMN zont DECIMAL(65,0) NOT NULL DEFAULT 0');
        if ($db->warning_count) throw new RuntimeException('DB-11.08: предупреждение ALTER; восстановите резервную копию до повторного запуска.');
    } finally {
        mysqli_report($previousMode);
    }
};
