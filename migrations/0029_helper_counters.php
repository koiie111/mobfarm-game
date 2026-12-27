<?php
// DB-11.10: уровень удобрителя и счётчик кормлений.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('DB-11.10: требуется таблица kolhoz_user InnoDB.');
        }
        $columns = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME IN ('soiler2','udob')")->fetch_all(MYSQLI_ASSOC);
        $known = array_column($columns, null, 'COLUMN_NAME');
        $definitions = ['soiler2' => ['int', '0'], 'udob' => ['decimal(65,0)', '0']];
        $add = [];
        foreach ($definitions as $name => [$type, $default]) {
            if (!isset($known[$name])) {
                $add[] = "ADD COLUMN `$name` $type NOT NULL DEFAULT 0";
                continue;
            }
            $column = $known[$name];
            if ($column['COLUMN_TYPE'] !== $type || $column['IS_NULLABLE'] !== 'NO' || (string)$column['COLUMN_DEFAULT'] !== $default || $column['EXTRA'] !== '' || $column['GENERATION_EXPRESSION'] !== '') {
                throw new RuntimeException("DB-11.10: несовместимое поле kolhoz_user.$name; данные не изменены.");
            }
        }
        $journal = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_journal'")->fetch_assoc();
        if ($journal !== null) {
            if ($journal['TABLE_TYPE'] !== 'BASE TABLE' || $journal['ENGINE'] !== 'InnoDB') throw new RuntimeException('DB-11.10: несовместимая таблица kolhoz_journal; данные не изменены.');
            $rows = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA,COLUMN_KEY,CHARACTER_SET_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_journal'")->fetch_all(MYSQLI_ASSOC);
            $actual = array_column($rows, null, 'COLUMN_NAME');
            foreach (['id'=>'bigint unsigned','id_user'=>'int','works'=>'text','garden'=>'varchar(100)','time'=>'bigint unsigned'] as $name => $type) {
                if (!isset($actual[$name]) || $actual[$name]['COLUMN_TYPE'] !== $type || $actual[$name]['IS_NULLABLE'] !== 'NO' || (in_array($name, ['works', 'garden'], true) && $actual[$name]['CHARACTER_SET_NAME'] !== 'utf8mb4') || ($name === 'id' && ($actual[$name]['EXTRA'] !== 'auto_increment' || $actual[$name]['COLUMN_KEY'] !== 'PRI'))) {
                    throw new RuntimeException("DB-11.10: несовместимое поле kolhoz_journal.$name; данные не изменены.");
                }
            }
        }
        if ($add) {
            $db->query('ALTER TABLE kolhoz_user ' . implode(', ', $add));
            if ($db->warning_count) throw new RuntimeException('DB-11.10: предупреждение ALTER; восстановите резервную копию до повторного запуска.');
        }
        if ($journal === null) {
            $db->query("CREATE TABLE kolhoz_journal (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, id_user INT NOT NULL, works TEXT NOT NULL, garden VARCHAR(100) NOT NULL, time BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if ($db->warning_count) throw new RuntimeException('DB-11.10: предупреждение CREATE; восстановите резервную копию до повторного запуска.');
        }
    } finally {
        mysqli_report($previousMode);
    }
};
