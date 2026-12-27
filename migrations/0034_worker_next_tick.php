<?php
// PERF-13: ограничить частоту работников на запросе, сохранив балансы и состояние.
return static function (mysqli $db): void {
    $mode=(new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE']!=='BASE TABLE' || $table['ENGINE']!=='InnoDB') throw new RuntimeException('PERF-13: kolhoz_user must be InnoDB.');
        $column=$db->query("SELECT COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='worker_next_tick_us'")->fetch_assoc();
        if ($column) {
            if ($column['COLUMN_TYPE']!=='bigint unsigned' || $column['IS_NULLABLE']!=='NO' || (string)$column['COLUMN_DEFAULT']!=='0' || $column['EXTRA']!=='' || $column['GENERATION_EXPRESSION']!=='') throw new RuntimeException('PERF-13: incompatible kolhoz_user.worker_next_tick_us; data unchanged.');
            return;
        }
        $db->query('ALTER TABLE kolhoz_user ADD COLUMN worker_next_tick_us BIGINT UNSIGNED NOT NULL DEFAULT 0');
        if (mysqli_warning_count($db)) throw new RuntimeException('PERF-13: ALTER warning; inspect schema and backup before retrying.');
    } finally {mysqli_report($mode);}
};
