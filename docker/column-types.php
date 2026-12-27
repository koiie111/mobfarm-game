<?php
// Отчёт о строковых колонках, в которых по факту хранятся числа (DB-04.01).
// Запуск: make column-types  (читает БД DB_NAME, по умолчанию kolhoz; ничего не меняет).
// В отчёт попадают только агрегаты (счётчики, максимумы), без значений из строк игроков.

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "column-types.php запускается только из CLI\n");
    exit(1);
}

$host = getenv('DB_HOST') ?: 'db';
$user = getenv('DB_USER') ?: 'kolhoz';
$password = getenv('DB_PASSWORD') !== false ? (string)getenv('DB_PASSWORD') : 'kolhoz';
$database = getenv('DB_NAME') ?: 'kolhoz';

mysqli_report(MYSQLI_REPORT_OFF);
$db = mysqli_connect($host, $user, $password, $database);
if (!$db) {
    fwrite(STDERR, "Не удалось подключиться к БД {$database}: " . mysqli_connect_error() . "\n");
    exit(1);
}
mysqli_set_charset($db, 'utf8mb4');

$cols = [];
$res = mysqli_query($db, "SELECT table_name AS table_name, column_name AS column_name, data_type AS data_type, character_maximum_length AS character_maximum_length
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND data_type IN ('char','varchar','tinytext','text','mediumtext','longtext')
    ORDER BY table_name, ordinal_position");
while ($r = mysqli_fetch_assoc($res)) {
    $cols[] = $r;
}

$int = '^-?[0-9]+$';
$sci = '^-?[0-9]+(\\\\.[0-9]+)?[eE][+-]?[0-9]+$';
$dec = '^-?[0-9]+\\\\.[0-9]+$';
$numeric = [];
$skipped = 0;
foreach ($cols as $c) {
    $t = '`' . str_replace('`', '', $c['table_name']) . '`';
    $col = '`' . str_replace('`', '', $c['column_name']) . '`';
    $sql = "SELECT COUNT(*) total,
        SUM($col IS NULL) nulls,
        SUM($col = '') empties,
        SUM($col REGEXP '$int') ints,
        SUM($col REGEXP '$sci') scis,
        SUM($col REGEXP '$dec') decs,
        MAX(CASE WHEN $col REGEXP '$int' THEN CAST($col AS DECIMAL(65,0)) END) maxv,
        MIN(CASE WHEN $col REGEXP '$int' THEN CAST($col AS DECIMAL(65,0)) END) minv,
        MAX(LENGTH($col)) maxlen
        FROM $t";
    $q = mysqli_query($db, $sql);
    if (!$q) {
        fwrite(STDERR, "{$c['table_name']}.{$c['column_name']}: " . mysqli_error($db) . "\n");
        continue;
    }
    $s = mysqli_fetch_assoc($q);
    $total = (int)$s['total'];
    $nulls = (int)$s['nulls'];
    $empties = (int)$s['empties'];
    $ints = (int)$s['ints'];
    $scis = (int)$s['scis'];
    $decs = (int)$s['decs'];
    $filled = $total - $nulls - $empties;
    if ($total === 0 || $ints + $scis + $decs === 0) {
        $skipped++;
        continue;
    }
    $garbage = $filled - $ints - $scis - $decs;
    // «Числовая» колонка: непустые значения — только числа (допуская мусор не более 1%).
    if ($garbage * 100 > $filled) {
        $skipped++;
        continue;
    }
    $numeric[] = $c + $s + ['garbage' => $garbage, 'total' => $total];
}

$md = "# Числа в строковых колонках (DB-04.01)\n\n";
$md .= "Сгенерировано `docker/column-types.php` (`make column-types`) по БД `$database`. ";
$md .= "Только агрегаты, значений игроков нет.\n\n";
$md .= "Всего строковых колонок: " . count($cols) . "; числовыми признаны " . count($numeric) . " (непустые значения — числа, мусор ≤ 1%); остальные пропущены ($skipped).\n\n";
$md .= "Столбцы: **строк** — всего в таблице; **пусто** — `''`; **NULL**; **целых** — совпадают с `-?[0-9]+`; **научная** — `1.0E+15` и т. п. (после `float`-записи); **дробных**; **мусор** — не число; **min / max** — по целым; **длина** — максимальная длина значения.\n\n";
$md .= "| Таблица | Колонка | Тип | Строк | Пусто | NULL | Целых | Научная | Дробных | Мусор | min | max | Длина |\n";
$md .= "|---|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|\n";
foreach ($numeric as $n) {
    $type = $n['data_type'] . ($n['character_maximum_length'] && $n['data_type'] !== 'text' ? "({$n['character_maximum_length']})" : '');
    $md .= sprintf("| %s | %s | %s | %d | %d | %d | %d | %d | %d | %d | %s | %s | %d |\n",
        $n['table_name'], $n['column_name'], $type, $n['total'], $n['empties'], $n['nulls'],
        $n['ints'], $n['scis'], $n['decs'], $n['garbage'],
        $n['minv'] ?? '', $n['maxv'] ?? '', $n['maxlen']);
}

$md .= "\n## Колонки с научной нотацией или дробными значениями\n\n";
$bad = array_filter($numeric, fn($n) => $n['scis'] > 0 || $n['decs'] > 0 || $n['garbage'] > 0);
if (!$bad) {
    $md .= "Нет.\n";
} else {
    $md .= "Миграция DB-04.02 должна привести их к целому (или записать в лог миграции).\n\n";
    foreach ($bad as $n) {
        $md .= sprintf("- `%s.%s`: научная %d, дробных %d, мусор %d\n", $n['table_name'], $n['column_name'], $n['scis'], $n['decs'], $n['garbage']);
    }
}

$out = dirname(__DIR__) . '/reports/column-types.md';
if (!is_dir(dirname($out))) mkdir(dirname($out), 0755, true);
if (file_put_contents($out, $md) === false) exit(1);
echo "Записано: reports/column-types.md (" . count($numeric) . " числовых колонок из " . count($cols) . ")\n";
