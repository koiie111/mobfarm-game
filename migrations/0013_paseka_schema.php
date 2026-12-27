<?php
// DB-11.04: состояние существующей пасеки; продажа мёда остаётся без неподтверждённой формулы.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $user = $db->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='paseka_time'")->fetch_assoc();
    if ($user !== null && !in_array($user['DATA_TYPE'], ['tinyint','smallint','mediumint','int','bigint','decimal'], true)) {
        throw new RuntimeException('DB-11.04: существующее поле paseka_time требует ручной проверки; данные не менялись.');
    }
    $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_paseka_belts'")->fetch_assoc();
    if ($table !== null) {
        if ($table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') throw new RuntimeException('DB-11.04: kolhoz_paseka_belts должна быть таблицей InnoDB.');
        $columns = $db->query("SELECT COLUMN_NAME,DATA_TYPE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_paseka_belts'")->fetch_all(MYSQLI_ASSOC);
        $byName = array_column($columns, null, 'COLUMN_NAME');
        foreach (['id','id_user','product','start_time','end_time','acceleration','results'] as $column) {
            if (!isset($byName[$column])) throw new RuntimeException("DB-11.04: в kolhoz_paseka_belts отсутствует $column; данные не менялись.");
            $allowed = in_array($column, ['product','acceleration'], true)
                ? ['enum','set','tinyint','smallint','mediumint','int','bigint','decimal','varchar','char']
                : ['tinyint','smallint','mediumint','int','bigint','decimal'];
            if (!in_array($byName[$column]['DATA_TYPE'], $allowed, true)) throw new RuntimeException("DB-11.04: неожиданный тип kolhoz_paseka_belts.$column.");
        }
        if (!str_contains($byName['id']['EXTRA'], 'auto_increment')) throw new RuntimeException('DB-11.04: у ульев отсутствует AUTO_INCREMENT.');
    }
    if ($user === null) $db->query('ALTER TABLE kolhoz_user ADD COLUMN paseka_time INT UNSIGNED NOT NULL DEFAULT 0');
    if ($table === null) {
        $db->query("CREATE TABLE kolhoz_paseka_belts (
            id INT NOT NULL AUTO_INCREMENT, id_user INT NOT NULL DEFAULT 0,
            product TINYINT NOT NULL DEFAULT 0, start_time INT UNSIGNED NOT NULL DEFAULT 0,
            end_time INT UNSIGNED NOT NULL DEFAULT 0, acceleration TINYINT NOT NULL DEFAULT 0,
            results DECIMAL(65,0) NOT NULL DEFAULT 0,
            PRIMARY KEY(id), KEY db11_paseka_user (id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
};
