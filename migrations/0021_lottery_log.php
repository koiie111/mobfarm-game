<?php
// DB-11.06: журнал существующих призов без вымышленных записей.
// Откат: восстановить резервную копию; журнал с данными не удалять.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_lottery'")->fetch_assoc();
        if ($table !== null) {
            if ($table['ENGINE'] !== 'InnoDB' || $table['TABLE_TYPE'] !== 'BASE TABLE') throw new RuntimeException('DB-11.06: несовместимая таблица kolhoz_lottery');
            $rows = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA,CHARACTER_SET_NAME,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_lottery'")->fetch_all(MYSQLI_ASSOC);
            $columns = array_column($rows, null, 'COLUMN_NAME');
            foreach (['id','nick','present','time','id_user'] as $column) if (!isset($columns[$column])) throw new RuntimeException("DB-11.06: отсутствует поле kolhoz_lottery.$column");
            $types = ['id'=>'int','nick'=>'varchar(255)','present'=>'decimal(65,0)','time'=>'int unsigned','id_user'=>'int'];
            foreach ($types as $column => $type) if ($columns[$column]['COLUMN_TYPE'] !== $type) throw new RuntimeException("DB-11.06: несовместимый тип kolhoz_lottery.$column");
            if (!str_contains($columns['id']['EXTRA'], 'auto_increment') || $columns['nick']['CHARACTER_SET_NAME'] !== 'utf8mb4' || $columns['id_user']['IS_NULLABLE'] !== 'YES' || $columns['id_user']['COLUMN_DEFAULT'] !== null) throw new RuntimeException('DB-11.06: несовместимое определение полей kolhoz_lottery');
            $pk = $db->query("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_lottery' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
            if (array_column($pk, 'COLUMN_NAME') !== ['id']) throw new RuntimeException('DB-11.06: несовместимый первичный ключ kolhoz_lottery');
            return;
        }
        $db->query("CREATE TABLE kolhoz_lottery (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nick VARCHAR(255) NOT NULL,
            present DECIMAL(65,0) NOT NULL,
            time INT UNSIGNED NOT NULL,
            id_user INT NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } finally {
        mysqli_report($previousMode);
    }
};
