<?php
// Экспорт только схемы и разрешённых справочников; строки игроков не читаются.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
$db->set_charset('utf8mb4');
$db->query("SET SESSION sql_mode=''");
$catalogs = ['kolhoz_plant', 'kolhoz_plant2', 'kolhoz_plant_sh', 'kolhoz_pet',
    'kolhoz_tree', 'kolhoz_soil', 'kolhoz_soil2', 'kolhoz_soil_sh', 'kolhoz_fish',
    'kolhoz_level', 'kolhoz_gift', 'kolhoz_gift_cat', 'kolhoz_smiles', 'chat_vopros',
    'kolhoz_korm', 'kolhoz_works', 'kolhoz_food', 'kolhoz_factories', 'adminka'];
$tables = array_column($db->query('SHOW TABLES')->fetch_all(), 0);
sort($tables);
foreach ($catalogs as $table) {
    if (!in_array($table, $tables, true)) {
        throw new RuntimeException('Нет справочника: ' . $table);
    }
}
$sql = "-- Анонимная фикстура F-03. Пересоздать: make fixture\nSET NAMES utf8mb4;\nSET SESSION sql_mode='';\n";
foreach ($tables as $table) {
    $identifier = '`' . str_replace('`', '``', $table) . '`';
    $schema = $db->query('SHOW CREATE TABLE ' . $identifier)->fetch_row()[1];
    // Счётчик исходных игроков/сообщений не нужен в пустой тестовой таблице.
    $schema = preg_replace('/ AUTO_INCREMENT=\d+/', '', $schema);
    $sql .= $schema . ";\n\n";
    if (!in_array($table, $catalogs, true)) {
        continue;
    }
    $rows = $db->query('SELECT * FROM ' . $identifier . ' ORDER BY `id`')->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as $row) {
        $values = array_map(static fn($value) => $value === null ? 'NULL' : "'" . $db->real_escape_string($value) . "'", $row);
        $columns = array_map(static fn($column) => '`' . str_replace('`', '``', $column) . '`', array_keys($row));
        $sql .= 'INSERT INTO ' . $identifier . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n";
    }
    $sql .= "\n";
}
// Начальные значения берутся из типов колонок, а не из профиля реального игрока.
$defaults = [];
foreach ($db->query('SHOW COLUMNS FROM `kolhoz_user`')->fetch_all(MYSQLI_ASSOC) as $column) {
    if ($column['Field'] === 'id') {
        continue;
    }
    if (str_starts_with($column['Type'], 'enum(') || str_starts_with($column['Type'], 'set(')) {
        preg_match("/'([^']*)'/", $column['Type'], $match);
        $value = $column['Default'] ?? $match[1];
    } else {
        $value = $column['Default'] ?? (preg_match('/^(?:var)?char|text/', $column['Type']) ? '' : '0');
    }
    $defaults[] = '`' . $column['Field'] . "`='" . $db->real_escape_string($value) . "'";
}
$sql .= "-- Поля профилей заданы синтетически, включая числовые varchar.\n";
foreach ([1, 2, 3, 4] as $id) {
    $sql .= "INSERT INTO `kolhoz_user` SET `id`=$id," . implode(',', $defaults) . ";\n";
}
$sql .= file_get_contents(__DIR__ . '/../tests/fixtures/users.sql');
if (strlen($sql) > 2 * 1024 * 1024) {
    throw new RuntimeException('Фикстура превышает 2 МиБ');
}
$target = __DIR__ . '/../tests/fixtures/seed.sql';
if (file_put_contents($target . '.tmp', $sql) !== strlen($sql) || !rename($target . '.tmp', $target)) {
    throw new RuntimeException('Не удалось сохранить seed.sql');
}
echo 'Фикстура: ' . count($tables) . ' таблиц, ' . strlen($sql) . " байт\n";
