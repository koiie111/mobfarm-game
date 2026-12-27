<?php
// DB-11.09: существующие игровые действия используют оба счётчика.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('DB-11.09: требуется таблица kolhoz_user InnoDB.');
        }
        $columns = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME IN ('day_rating','forumpost')")->fetch_all(MYSQLI_ASSOC);
        $known = array_column($columns, null, 'COLUMN_NAME');
        $definitions = ['day_rating' => ['decimal(65,6)', '0.000000'], 'forumpost' => ['decimal(65,0)', '0']];
        $add = [];
        foreach ($definitions as $name => [$type, $default]) {
            if (!isset($known[$name])) {
                $add[] = "ADD COLUMN `$name` $type NOT NULL DEFAULT 0";
                continue;
            }
            $column = $known[$name];
            if ($column['COLUMN_TYPE'] !== $type || $column['IS_NULLABLE'] !== 'NO' || (string)$column['COLUMN_DEFAULT'] !== $default || $column['EXTRA'] !== '' || $column['GENERATION_EXPRESSION'] !== '') {
                throw new RuntimeException("DB-11.09: несовместимое поле kolhoz_user.$name; данные не изменены.");
            }
        }
        if ($add) {
            $db->query('ALTER TABLE kolhoz_user ' . implode(', ', $add));
            if ($db->warning_count) throw new RuntimeException('DB-11.09: предупреждение ALTER; восстановите резервную копию до повторного запуска.');
        }
    } finally {
        mysqli_report($previousMode);
    }
};
