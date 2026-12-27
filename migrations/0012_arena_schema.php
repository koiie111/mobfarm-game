<?php
// DB-11.02: схема действующего варианта арены, без выдуманных настроек боя.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $userColumns = [
        'hp' => 'INT NOT NULL DEFAULT 0',
        'hp_time' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'tachka' => 'INT NOT NULL DEFAULT 0',
        'time_tachka' => 'INT UNSIGNED NOT NULL DEFAULT 0',
    ];
    $rows = $db->query("SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_all(MYSQLI_ASSOC);
    $types = array_column($rows, 'DATA_TYPE', 'COLUMN_NAME');
    if (!$types) throw new RuntimeException('DB-11.02: таблица kolhoz_user не найдена.');
    foreach ($userColumns as $name => $_definition) {
        if (isset($types[$name]) && !in_array($types[$name], ['tinyint','smallint','mediumint','int','bigint','decimal'], true)) {
            throw new RuntimeException("DB-11.02: существующее поле kolhoz_user.$name требует ручной проверки; данные не менялись.");
        }
    }
    $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='msg_arena'")->fetch_assoc();
    if ($table !== null) {
        if ($table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') throw new RuntimeException('DB-11.02: msg_arena должна быть таблицей InnoDB.');
        $columns = $db->query("SELECT COLUMN_NAME,DATA_TYPE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='msg_arena'")->fetch_all(MYSQLI_ASSOC);
        $byName = array_column($columns, null, 'COLUMN_NAME');
        foreach (['id','usr','oponent','msg','time'] as $column) {
            if (!isset($byName[$column])) throw new RuntimeException("DB-11.02: в msg_arena отсутствует $column; данные не менялись.");
        }
        if (!str_contains($byName['id']['EXTRA'], 'auto_increment')) throw new RuntimeException('DB-11.02: в msg_arena отсутствует AUTO_INCREMENT.');
        foreach (['usr','oponent','msg'] as $column) {
            if (!in_array($byName[$column]['DATA_TYPE'], ['char','varchar','text','mediumtext','longtext'], true)) throw new RuntimeException("DB-11.02: неожиданный тип msg_arena.$column.");
        }
        foreach (['id','time'] as $column) {
            if (!in_array($byName[$column]['DATA_TYPE'], ['tinyint','smallint','mediumint','int','bigint','decimal'], true)) throw new RuntimeException("DB-11.02: неожиданный тип msg_arena.$column.");
        }
    }
    foreach ($userColumns as $name => $definition) {
        if (!isset($types[$name])) $db->query("ALTER TABLE kolhoz_user ADD COLUMN `$name` $definition");
    }
    if ($table === null) {
        $db->query("CREATE TABLE msg_arena (
            id INT NOT NULL AUTO_INCREMENT, usr VARCHAR(25) NOT NULL DEFAULT '', oponent VARCHAR(25) NOT NULL DEFAULT '',
            msg TEXT NOT NULL, time INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY(id), KEY db11_oponent_id (oponent,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
};
