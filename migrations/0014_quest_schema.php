<?php
// DB-11.03: схема заданий без выдуманных заданий и без предположений о происхождении старого товара.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $columns = [
        'kolhoz_user' => ['last_zadanie' => 'INT NOT NULL DEFAULT 0', 'zad_set' => 'INT NOT NULL DEFAULT 0'],
        'kolhoz_warehouse' => ['shop' => 'TINYINT NULL DEFAULT NULL'],
    ];
    $known = [];
    foreach ($columns as $table => $wanted) {
        $rows = $db->execute_query('SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])->fetch_all(MYSQLI_ASSOC);
        $known[$table] = array_column($rows, 'DATA_TYPE', 'COLUMN_NAME');
        if (!$known[$table]) throw new RuntimeException("DB-11.03: таблица $table не найдена.");
        foreach ($wanted as $column => $_definition) {
            $allowed = $column === 'shop' ? ['tinyint','smallint','mediumint','int','bigint','decimal','enum','set','varchar','char']
                : ['tinyint','smallint','mediumint','int','bigint','decimal'];
            if (isset($known[$table][$column]) && !in_array($known[$table][$column], $allowed, true)) {
                throw new RuntimeException("DB-11.03: существующее поле $table.$column требует ручной проверки; данные не менялись.");
            }
        }
    }
    $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='zadaniy'")->fetch_assoc();
    if ($table !== null) {
        if ($table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') throw new RuntimeException('DB-11.03: zadaniy должна быть таблицей InnoDB.');
        $rows = $db->query("SELECT COLUMN_NAME,DATA_TYPE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='zadaniy'")->fetch_all(MYSQLI_ASSOC);
        $byName = array_column($rows, null, 'COLUMN_NAME');
        foreach (['id','id_plant','level','count','priz'] as $column) {
            if (!isset($byName[$column])) throw new RuntimeException("DB-11.03: в zadaniy отсутствует $column; данные не менялись.");
            if (!in_array($byName[$column]['DATA_TYPE'], ['tinyint','smallint','mediumint','int','bigint','decimal'], true)) {
                throw new RuntimeException("DB-11.03: неожиданный тип zadaniy.$column.");
            }
        }
        if (!str_contains($byName['id']['EXTRA'], 'auto_increment')) throw new RuntimeException('DB-11.03: в zadaniy отсутствует AUTO_INCREMENT.');
        if ($db->query('SELECT 1 FROM zadaniy WHERE count IS NULL OR count <= 0 LIMIT 1')->num_rows > 0) {
            throw new RuntimeException('DB-11.03: в zadaniy есть недопустимое количество; данные не менялись.');
        }
    }
    foreach ($columns as $target => $wanted) {
        foreach ($wanted as $column => $definition) {
            if (!isset($known[$target][$column])) $db->query("ALTER TABLE `$target` ADD COLUMN `$column` $definition");
        }
    }
    if ($table === null) {
        $db->query("CREATE TABLE zadaniy (
            id INT NOT NULL AUTO_INCREMENT, id_plant INT NOT NULL, level INT NOT NULL DEFAULT 1,
            count DECIMAL(65,6) NOT NULL, priz DECIMAL(65,6) NOT NULL,
            PRIMARY KEY(id), KEY db11_quest_level (level), CHECK (count > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
};
