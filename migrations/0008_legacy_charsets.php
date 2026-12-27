<?php
// DB-03.03: явный выбор для каждого столбца cp1251/latin1 с не-ASCII данными.
return function (mysqli $db): void {
    $json = getenv('MIGRATION_CHARSET_ENCODING_MAP');
    $map = $json === false || $json === '' ? [] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($map) || ($map !== [] && array_is_list($map))) {
        throw new RuntimeException('DB-03.03: MIGRATION_CHARSET_ENCODING_MAP должен быть JSON-объектом.');
    }
    $migrate = require __DIR__ . '/support/charset.php';
    $migrate($db, ['cp1251', 'latin1', 'utf8mb4'], $map);
    $database = $db->query('SELECT DATABASE()')->fetch_row()[0];
    $db->query('ALTER DATABASE `' . str_replace('`', '``', $database) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
};
