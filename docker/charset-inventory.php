<?php
// DB-03: инвентаризация метаданных и агрегатов без вывода данных игроков.
// Не подтверждает правильную кодировку данных и не заменяет резервную копию.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('DB_HOST') ?: 'db',
    getenv('DB_USER') ?: 'kolhoz',
    getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : 'kolhoz',
    getenv('DB_NAME') ?: 'kolhoz'
);
$db->set_charset('utf8mb4');
$columns = $db->query("SELECT TABLE_NAME, COLUMN_NAME, CHARACTER_SET_NAME, COLLATION_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND CHARACTER_SET_NAME IS NOT NULL
    ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetch_all(MYSQLI_ASSOC);
foreach ($columns as $column) {
    $table = '`' . str_replace('`', '``', $column['TABLE_NAME']) . '`';
    $name = '`' . str_replace('`', '``', $column['COLUMN_NAME']) . '`';
    $charset = $column['CHARACTER_SET_NAME'];
    $suffix = '';
    if (in_array($charset, ['cp1251', 'latin1'], true)) {
        // Считаем непустые значения с байтами старше ASCII; содержимое не выводим.
        $count = $db->query("SELECT COUNT(*) AS n FROM $table WHERE $name IS NOT NULL AND CAST(CONVERT($name USING ascii) AS BINARY) <> CAST($name AS BINARY)")->fetch_assoc();
        $suffix = " non_ascii=" . $count['n'];
    }
    printf("%s.%s %s %s %s(%s)%s\n", $column['TABLE_NAME'], $column['COLUMN_NAME'], $charset,
        $column['COLLATION_NAME'], $column['DATA_TYPE'], $column['CHARACTER_MAXIMUM_LENGTH'], $suffix);
}
