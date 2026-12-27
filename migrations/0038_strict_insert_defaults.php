<?php
// DB-09: прежние неявные значения для неполных INSERT действующих обработчиков.
// Откат: остановить запись и сверить DEFAULT с сохранённой исходной схемой.
// Для добавленных здесь значений выполнить ALTER COLUMN ... DROP DEFAULT,
// вернуть совместимый код и удалить запись версии из schema_migrations.
return static function (mysqli $db): void {
    $numeric = ['search_accelerator', 'diamond', 'elysium_open', 'almaznaya_time', 'plat_rol_time', 'euro_bank_lev', 'euro_bank_time', 'last_plant2', 'harvester2', 'last_soil2', 'cultivator2', 'pkey', 'status_icon', 'sh_myfarm_komp'];
    $strings = ['color_nick', 'plat_rol', 'gorod_brak', 'on', 'ona', 'onyes', 'onayes', 'avtor', 'ikonka', 'brak', 'famil', 'strana', 'icq', 'skype', 'obo', 'read_obyv', 'poluch_podarok', 'public_mail', 'mail_not_shit', 'mypet', 'tel'];
    // Создание боя и вступление заполняют разные части строки tmp_arena.
    $columns = [
        'arena_h' => ['msg' => ['int', '0']],
        'tmp_arena' => [
            'id_user' => ['int', '0'],
            'time' => ['varchar', "''"],
            'losetime' => ['varchar', "''"],
            'protect' => ['varchar', "''"],
            'attack' => ['varchar', "''"],
        ],
    ];
    foreach ($numeric as $name) $columns['kolhoz_user'][$name] = ['int', '0'];
    foreach ($strings as $name) $columns['kolhoz_user'][$name] = ['varchar', "''"];
    foreach (['kolhoz_vin', 'kolhoz_loc_money', 'kolhoz_loc_rubies'] as $table) {
        foreach (['product', 'acceleration', 'start_time', 'end_time', 'results'] as $name) $columns[$table][$name] = ['int', '0'];
    }
    foreach (['time', 'zver_a', 'zver_b', 'zver_c', 'zver_d', 'zver_e', 'zver_f', 'zver_h', 'zver_i', 'zver_j', 'zvereu_ubito'] as $name) $columns['oxota'][$name] = ['bigint', '0'];
    foreach (['kolhoz_lab_o', 'kolhoz_lab_m', 'kolhoz_lab_t'] as $table) {
        for ($i = 5; $i <= 104; $i++) $columns[$table][(string)$i] = ['varchar', "''"];
    }

    // Проверяем все определения до первого ALTER; существующие defaults владельца сохраняем.
    $changes = [];
    foreach ($columns as $table => $fields) {
        $result = $db->execute_query('SELECT COLUMN_NAME,DATA_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table]);
        if (!$result) throw new RuntimeException("DB-09: не удалось прочитать схему $table");
        $metadata = [];
        while ($row = $result->fetch_assoc()) $metadata[$row['COLUMN_NAME']] = $row;
        foreach ($fields as $name => [$type, $default]) {
            $row = $metadata[$name] ?? null;
            if (!$row || $row['DATA_TYPE'] !== $type || $row['IS_NULLABLE'] !== 'NO' || $row['EXTRA'] !== '') {
                throw new RuntimeException("DB-09: несовместимый столбец $table.$name");
            }
            if ($row['COLUMN_DEFAULT'] === null) $changes[$table][] = "ALTER COLUMN `$name` SET DEFAULT $default";
        }
    }
    foreach ($changes as $table => $clauses) {
        if (!$db->query("ALTER TABLE `$table` " . implode(', ', $clauses))) throw new RuntimeException("DB-09: не удалось изменить defaults $table");
    }
};
