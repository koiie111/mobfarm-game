<?php
// DB-02: перевод всех таблиц MyISAM в InnoDB (транзакции, блокировки строк).
// У таблиц без PRIMARY KEY, где есть UNIQUE KEY только по `id`, этот ключ заменяется на PRIMARY KEY (id).
// Таблицы без `id` (gorod_conf, kolhoz_lab_*, sheeps) остаются без PK: InnoDB создаст скрытый ключ.
// kolhoz_lab_m/o/t (100 колонок varchar(32) utf8mb3) не помещаются в InnoDB (row size > 8126):
// после проверки, что данные чисто ASCII, они переводятся в ascii (DB-03/DB-04 учесть при смене кодировки/типов).
// Идемпотентна: уже переведённые таблицы пропускаются. Крупные журналы идут последними.
// Откат: ALTER TABLE <t> ENGINE=MyISAM (PRIMARY KEY можно оставить); перед выкладкой на прод — бэкап (OPS-03).
return function (mysqli $db): void {
    $res = $db->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE = 'MyISAM'
         ORDER BY (TABLE_NAME IN ('kolhoz_collective_cash','kolhoz_collective_rating')), TABLE_NAME"
    );
    if (!$res instanceof mysqli_result) {
        throw new RuntimeException('Не удалось получить список таблиц: ' . $db->error);
    }
    $tables = array_column($res->fetch_all(MYSQLI_ASSOC), 'TABLE_NAME');

    foreach ($tables as $table) {
        $q = '`' . str_replace('`', '``', $table) . '`';

        $idx = $db->query("SHOW INDEX FROM $q");
        if (!$idx instanceof mysqli_result) {
            throw new RuntimeException("Не удалось прочитать индексы $table: " . $db->error);
        }
        $hasPk = false;
        $uniqueId = null;
        $cols = [];
        foreach ($idx->fetch_all(MYSQLI_ASSOC) as $row) {
            if ($row['Key_name'] === 'PRIMARY') {
                $hasPk = true;
            }
            $cols[$row['Key_name']][] = $row;
        }
        foreach ($cols as $name => $parts) {
            if ($name !== 'PRIMARY' && count($parts) === 1 && (int)$parts[0]['Non_unique'] === 0
                && $parts[0]['Column_name'] === 'id' && $parts[0]['Null'] === '') {
                $uniqueId = $name;
            }
        }

        $alter = "ALTER TABLE $q";
        if (!$hasPk && $uniqueId !== null) {
            $alter .= ' DROP INDEX `' . str_replace('`', '``', $uniqueId) . '`, ADD PRIMARY KEY (`id`),';
        }
        $alter .= ' ENGINE=InnoDB';

        echo "  $table: " . ($hasPk || $uniqueId === null ? '' : 'UNIQUE(id) → PRIMARY KEY, ') . "InnoDB\n";
        if (!$db->query($alter) && $db->errno === 1118) {
            echo "    строка слишком широкая: проверка ASCII и перевод в ascii\n";
            $cond = [];
            $c = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->real_escape_string($table) . "' AND CHARACTER_SET_NAME IS NOT NULL");
            foreach ($c->fetch_all(MYSQLI_NUM) as [$col]) {
                $cc = '`' . str_replace('`', '``', $col) . '`';
                $cond[] = "$cc <> CONVERT($cc USING ascii)";
            }
            $bad = $db->query("SELECT 1 FROM $q WHERE " . implode(' OR ', $cond) . ' LIMIT 1');
            if (!$bad instanceof mysqli_result || $bad->num_rows > 0) {
                throw new RuntimeException("$table содержит не-ASCII данные, перевод в ascii невозможен.");
            }
            $ok = $db->query("ALTER TABLE $q CONVERT TO CHARACTER SET ascii, ENGINE=InnoDB");
        } else {
            $ok = $db->errno === 0;
        }
        if (!$ok) {
            throw new RuntimeException("Не удалось перевести $table в InnoDB: " . $db->error);
        }
    }
};
