<?php
// DB-11: пятый флаг голоса по существующей форме опроса, без создания голосов.
return function (mysqli $db): void {
    $mode=(new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='golos_var'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE']!=='BASE TABLE' || $table['ENGINE']!=='InnoDB') throw new RuntimeException('DB-11: требуется golos_var InnoDB.');
        $columns=$db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,CHARACTER_SET_NAME,COLLATION_NAME,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='golos_var' AND COLUMN_NAME IN ('var3','var4','var5')")->fetch_all(MYSQLI_ASSOC);
        $columns=array_column($columns,null,'COLUMN_NAME');
        $compatible=static function (?array $column): bool {
            return $column!==null && $column['COLUMN_TYPE']==='text' && $column['IS_NULLABLE']==='YES'
                && str_replace("\\'", "'", (string)$column['COLUMN_DEFAULT'])==="_utf8mb4'0'"
                && $column['CHARACTER_SET_NAME']==='utf8mb4' && $column['COLLATION_NAME']==='utf8mb4_unicode_ci'
                && $column['EXTRA']==='DEFAULT_GENERATED' && $column['GENERATION_EXPRESSION']==='';
        };
        if (!$compatible($columns['var3'] ?? null) || !$compatible($columns['var4'] ?? null)) throw new RuntimeException('DB-11: несовместимые поля golos_var.var3/var4.');
        if (isset($columns['var5'])) {
            if (!$compatible($columns['var5'])) throw new RuntimeException('DB-11: несовместимое поле golos_var.var5; данные не изменены.');
            return;
        }
        $db->query("ALTER TABLE golos_var ADD COLUMN var5 TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT (_utf8mb4'0')");
        if ($db->warning_count) throw new RuntimeException('DB-11: предупреждение ALTER; восстановите резервную копию.');
    } finally { mysqli_report($mode); }
};
