<?php
// DB-11: persistent daily gift state; rewards remain in the existing handler.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_podarok'")->fetch_assoc();
    if ($table !== null) {
        if ($table['ENGINE'] !== 'InnoDB' || $table['TABLE_TYPE'] !== 'BASE TABLE') throw new RuntimeException('DB-11: unexpected kolhoz_podarok table');
        $rows = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_podarok'")->fetch_all(MYSQLI_ASSOC);
        $columns = array_column($rows, null, 'COLUMN_NAME');
        foreach (['user_id'=>'int','last_auth'=>'int unsigned','stage'=>'int'] as $name => $type) {
            if (!isset($columns[$name]) || $columns[$name]['COLUMN_TYPE'] !== $type || $columns[$name]['IS_NULLABLE'] !== 'NO') throw new RuntimeException("DB-11: unexpected kolhoz_podarok.$name");
        }
        if ((string)$columns['last_auth']['COLUMN_DEFAULT'] !== '0' || (string)$columns['stage']['COLUMN_DEFAULT'] !== '1') throw new RuntimeException('DB-11: unexpected kolhoz_podarok defaults');
        $pk = $db->query("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_podarok' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        if (array_column($pk, 'COLUMN_NAME') !== ['user_id']) throw new RuntimeException('DB-11: kolhoz_podarok requires PRIMARY KEY(user_id)');
        return;
    }
    $db->query('CREATE TABLE kolhoz_podarok (user_id INT NOT NULL PRIMARY KEY, last_auth INT UNSIGNED NOT NULL DEFAULT 0, stage INT NOT NULL DEFAULT 1) ENGINE=InnoDB');
};
