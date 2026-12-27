<?php
// DB-11.01: отсутствующая схема шахты. Справочник остаётся пустым.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $userColumns = [
        'bomber' => 'INT NOT NULL DEFAULT 0',
        'count_cp2' => 'INT NOT NULL DEFAULT 0',
        'cvest5' => 'DECIMAL(65,0) NOT NULL DEFAULT 0',
        'energi' => 'DECIMAL(65,2) NOT NULL DEFAULT 0',
        'last_mine' => 'INT NOT NULL DEFAULT 0',
        'last_recipes' => 'INT NOT NULL DEFAULT 0',
        'magnet' => 'INT NOT NULL DEFAULT 0',
        'mine' => 'INT NOT NULL DEFAULT 0',
        'time_cp2' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'umoney2' => 'DECIMAL(65,0) NOT NULL DEFAULT 0',
    ];
    $tables = [
        'kolhoz_mine' => [
            'required' => ['id', 'id_user', 'id_plant2', 'bomb', 'cultivator2', 'soil2', 'time', 'time_soil2', 'time_water2'],
            'sql' => "CREATE TABLE kolhoz_mine (
                id INT NOT NULL AUTO_INCREMENT, id_user INT NOT NULL DEFAULT 0, id_plant2 INT NOT NULL DEFAULT 0,
                bomb TINYINT NOT NULL DEFAULT 0, cultivator2 TINYINT NOT NULL DEFAULT 0,
                soil2 TINYINT NOT NULL DEFAULT 0, time INT UNSIGNED NOT NULL DEFAULT 0,
                time_soil2 INT UNSIGNED NOT NULL DEFAULT 0, time_water2 INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY(id), KEY db11_user_plant (id_user,id_plant2)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
        'kolhoz_quarry' => [
            'required' => ['id', 'name', 'cena', 'rating', 'count', 'time', 'money', 'time_soil2', 'level', 'image'],
            'sql' => "CREATE TABLE kolhoz_quarry (
                id INT NOT NULL AUTO_INCREMENT, name VARCHAR(500) NOT NULL DEFAULT '',
                cena DECIMAL(65,6) NOT NULL DEFAULT 0, rating DECIMAL(65,6) NOT NULL DEFAULT 0,
                count DECIMAL(65,6) NOT NULL, time INT UNSIGNED NOT NULL DEFAULT 0,
                money DECIMAL(65,6) NOT NULL DEFAULT 0, time_soil2 INT UNSIGNED NOT NULL DEFAULT 0,
                level INT NOT NULL DEFAULT 1, image INT NOT NULL DEFAULT 0,
                PRIMARY KEY(id), CHECK (count > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
        'kolhoz_storage' => [
            'required' => ['id', 'id_user', 'id_plant2', 'count', 'arena'],
            'sql' => "CREATE TABLE kolhoz_storage (
                id INT NOT NULL AUTO_INCREMENT, id_user INT NOT NULL DEFAULT 0, id_plant2 INT NOT NULL DEFAULT 0,
                count DECIMAL(65,0) NOT NULL DEFAULT 0, arena TINYINT NOT NULL DEFAULT 0,
                PRIMARY KEY(id), KEY db11_user_plant_arena (id_user,id_plant2,arena)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
    ];
    $existingUser = $db->query("SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_all(MYSQLI_ASSOC);
    $userTypes = array_column($existingUser, 'DATA_TYPE', 'COLUMN_NAME');
    if (!$userTypes) throw new RuntimeException('DB-11.01: таблица kolhoz_user не найдена.');
    foreach ($userColumns as $name => $_definition) {
        if (isset($userTypes[$name]) && !in_array($userTypes[$name], ['tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'decimal'], true)) {
            throw new RuntimeException("DB-11.01: существующее поле kolhoz_user.$name требует ручной проверки; данные не менялись.");
        }
    }
    $existing = [];
    foreach ($tables as $table => $spec) {
        $row = $db->execute_query('SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])->fetch_assoc();
        if ($row === null) continue;
        if ($row['TABLE_TYPE'] !== 'BASE TABLE' || $row['ENGINE'] !== 'InnoDB') throw new RuntimeException("DB-11.01: $table должна быть таблицей InnoDB.");
        $columns = $db->execute_query('SELECT COLUMN_NAME, DATA_TYPE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])->fetch_all(MYSQLI_ASSOC);
        $byName = array_column($columns, 'EXTRA', 'COLUMN_NAME');
        $types = array_column($columns, 'DATA_TYPE', 'COLUMN_NAME');
        foreach ($spec['required'] as $column) {
            if (!array_key_exists($column, $byName)) throw new RuntimeException("DB-11.01: в $table отсутствует столбец $column; данные не менялись.");
        }
        foreach ($spec['required'] as $column) {
            $allowed = $column === 'name' ? ['varchar', 'char', 'text', 'mediumtext', 'longtext']
                : (in_array($column, ['bomb', 'soil2', 'cultivator2', 'arena'], true)
                    ? ['enum', 'set', 'tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'decimal', 'varchar', 'char']
                    : ['tinyint', 'smallint', 'mediumint', 'int', 'bigint', 'decimal']);
            if (!in_array($types[$column], $allowed, true)) throw new RuntimeException("DB-11.01: неожиданный тип $table.$column; данные не менялись.");
        }
        if (!str_contains($byName['id'], 'auto_increment')) throw new RuntimeException("DB-11.01: в $table отсутствует AUTO_INCREMENT для id.");
        if ($table === 'kolhoz_quarry' && $db->query('SELECT 1 FROM kolhoz_quarry WHERE count IS NULL OR count <= 0 LIMIT 1')->num_rows > 0) {
            throw new RuntimeException('DB-11.01: в справочнике есть недопустимое количество; данные не менялись.');
        }
        $existing[$table] = true;
    }
    foreach ($userColumns as $name => $definition) {
        if (!isset($userTypes[$name])) {
            $db->query("ALTER TABLE kolhoz_user ADD COLUMN `$name` $definition");
        }
    }
    foreach ($tables as $table => $spec) {
        if (!isset($existing[$table])) $db->query($spec['sql']);
    }
};
