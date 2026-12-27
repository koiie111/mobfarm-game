<?php
// DB-05: индексы по запросам страниц и подтверждённым EXPLAIN. Повторный запуск безопасен.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $indexes = [
        ['kolhoz_user', 'db05_email', ['email']],
        ['kolhoz_petground', 'db05_user_pet', ['id_user', 'id_pet']],
        ['kolhoz_treeground', 'db05_user_pet', ['id_user', 'id_pet']],
        ['kolhoz_warehouse', 'db05_user_arena_fish', ['id_user', 'arena', 'fish']],
        ['kolhoz_collective_user', 'db05_user', ['id_user']],
        ['kolhoz_ban', 'db05_user_izg_time', ['id_user', 'izg', 'time']],
        ['jurnal', 'db05_user_read', ['id_user', 'read']],
        ['kolhoz_mail', 'db05_user_read_time', ['id_user', 'read', 'time']],
        ['kolhoz_mail', 'db05_user_contact_time', ['id_user', 'id_kont', 'time']],
        ['kolhoz_gifts', 'db05_user_read', ['id_user', 'read']],
        ['kolhoz_chat', 'db05_type_admod_pos', ['type', 'admod', 'pos']],
        ['kolhoz_chat', 'db05_mother_type_time', ['mother', 'type', 'time']],
        ['kolhoz_chat_viewers', 'db05_user_room', ['id_user', 'id_room']],
        ['kolhoz_forum', 'db05_mother_type_pin_time', ['mother', 'type', 'pined', 'time_obnov']],
        ['kolhoz_collective_rating', 'db05_user_collective_time', ['id_user', 'id_collective', 'time']],
    ];
    $quote = static fn(string $name): string => '`' . str_replace('`', '``', $name) . '`';
    $existing = [];
    $pending = [];
    foreach ($indexes as [$table, $name, $columns]) {
        if (!isset($existing[$table])) {
            $rows = $db->execute_query('SELECT INDEX_NAME, COLUMN_NAME, SUB_PART, EXPRESSION, IS_VISIBLE
                FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?
                ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table])->fetch_all(MYSQLI_ASSOC);
            $existing[$table] = [];
            foreach ($rows as $row) {
                $existing[$table][strtolower($row['INDEX_NAME'])][] = $row;
            }
        }
        $covered = false;
        foreach ($existing[$table] as $parts) {
            if (count($parts) < count($columns)) {
                continue;
            }
            $matches = true;
            foreach ($columns as $i => $column) {
                $part = $parts[$i];
                if ($part['COLUMN_NAME'] !== $column || $part['SUB_PART'] !== null
                    || $part['EXPRESSION'] !== null || $part['IS_VISIBLE'] !== 'YES') {
                    $matches = false;
                    break;
                }
            }
            if ($matches) {
                $covered = true;
                break;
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
        $list = implode(', ', array_map($quote, $columns));
        $db->query('ALTER TABLE ' . $quote($table) . ' ADD INDEX ' . $quote($name) . " ($list)");
        if ($db->warning_count !== 0) {
            throw new RuntimeException("DB-05: предупреждение при создании $table.$name; проверьте определение индекса.");
        }
        echo "  $table.$name: индекс добавлен\n";
    }
};
