<?php
// DB-05.02: индексы профиля и порядка рейтинга; повторный запуск безопасен.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $indexes = [
        ['kolhoz_gifts', 'db0502_contact', ['id_kont']],
        ['kolhoz_user', 'db0502_pol', ['pol']],
        ['kolhoz_user', 'db0502_level_rating', ['level', 'rating', 'id']],
        ['kolhoz_user', 'db0502_dostig_rating', ['dostig', 'rating', 'id']],
        ['kolhoz_user', 'db0502_tehnika_rating', ['tehnika', 'rating', 'id']],
        ['kolhoz_user', 'db0502_almaz_rating', ['almaz', 'rating', 'id']],
    ];
    $quote = static fn(string $name): string => '`' . str_replace('`', '``', $name) . '`';
    $existing = [];
    $pending = [];
    foreach ($indexes as [$table, $name, $columns]) {
        if (!isset($existing[$table])) {
            $rows = $db->execute_query('SELECT INDEX_NAME, COLUMN_NAME, SUB_PART, EXPRESSION, IS_VISIBLE, COLLATION
                FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?
                ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table])->fetch_all(MYSQLI_ASSOC);
            $existing[$table] = [];
            foreach ($rows as $row) {
                $existing[$table][strtolower($row['INDEX_NAME'])][] = $row;
            }
        }
        $covered = false;
        foreach ($existing[$table] as $indexName => $parts) {
            if (count($parts) < count($columns)) {
                if ($indexName === strtolower($name)) {
                    throw new RuntimeException("DB-05: индекс $table.$name уже существует с другим определением.");
                }
                continue;
            }
            $matches = true;
            foreach ($columns as $i => $column) {
                $part = $parts[$i];
                if ($part['COLUMN_NAME'] !== $column || $part['SUB_PART'] !== null
                    || $part['EXPRESSION'] !== null || $part['IS_VISIBLE'] !== 'YES'
                    || $part['COLLATION'] !== (count($columns) === 3 && $i < 2 ? 'D' : 'A')) {
                    $matches = false;
                    break;
                }
            }
            if ($indexName === strtolower($name) && !$matches) {
                throw new RuntimeException("DB-05: индекс $table.$name уже существует с другим определением.");
            }
            if ($matches) {
                $covered = true;
            }
        }
        if ($covered) {
            continue;
        }
        if (isset($existing[$table][strtolower($name)])) {
            throw new RuntimeException("DB-05: индекс $table.$name уже существует с другим определением.");
        }
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $actual = $db->execute_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME IN ($placeholders)", [$table, ...$columns]);
        if ($actual->num_rows !== count($columns)) {
            throw new RuntimeException("DB-05: в $table отсутствуют ожидаемые столбцы индекса $name.");
        }
        $pending[] = [$table, $name, $columns];
    }
    foreach ($pending as [$table, $name, $columns]) {
        $list = implode(', ', array_map(static fn(string $column, int $i): string =>
            $quote($column) . (count($columns) === 3 && $i < 2 ? ' DESC' : ' ASC'), $columns, array_keys($columns)));
        $db->query('ALTER TABLE ' . $quote($table) . ' ADD INDEX ' . $quote($name) . " ($list)");
        if ($db->warning_count !== 0) {
            throw new RuntimeException("DB-05: предупреждение при создании $table.$name; проверьте определение индекса.");
        }
        echo "  $table.$name: индекс добавлен\n";
    }
};
