<?php
declare(strict_types=1);

// Просматриваются только справочники. Отчёт выводит ID строк, требующих сверки.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
    $db->set_charset('utf8mb4');
    $db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    // Q-07. Остальные страницы справочников показывают числа непосредственно из таблиц.
    $issues = 0;
    foreach ([[1, 'Абрикос', 'cena', '100000'], [8, 'Нектарин', 'rating', '80000']] as [$id, $name, $field, $expected]) {
        $row = $db->execute_query("SELECT name, `$field` AS actual FROM kolhoz_tree WHERE id = ?", [$id])->fetch_assoc();
        if (!$row || $row['name'] !== $name || (string)$row['actual'] !== $expected) {
            echo "Расхождение с описанием: kolhoz_tree #$id, $field, ожидается $expected\n";
            ++$issues;
        }
    }

    foreach (['kolhoz_tree', 'kolhoz_pet', 'kolhoz_plant', 'kolhoz_plant2', 'kolhoz_plant_sh'] as $table) {
        // Соседние записи одного уровня могут иметь разные цены. Сравниваем
        // каждую строку с диапазоном предыдущего доступного уровня.
        $rows = $db->query("WITH levels AS (
            SELECT level, MAX(cena) AS max_price,
                   MIN(CASE WHEN rating > 0 THEN CAST(rating AS DECIMAL(65,6)) END) AS min_xp,
                   MAX(CAST(rating AS DECIMAL(65,6))) AS max_xp
            FROM `$table` GROUP BY level
        ), bounds AS (
            SELECT level, LAG(max_price) OVER (ORDER BY level) AS last_price,
                   LAG(min_xp) OVER (ORDER BY level) AS last_min,
                   LAG(max_xp) OVER (ORDER BY level) AS last_max FROM levels
        )
        SELECT t.id, t.level, t.cena < b.last_price AS cheaper,
               (t.rating > 0 AND (t.rating >= b.last_max * 10 AND b.last_max > 0
                   OR t.rating * 10 <= b.last_min)) AS xp_jump
        FROM `$table` t JOIN bounds b ON b.level = t.level ORDER BY t.level, t.id");
        $candidates = 0;
        foreach ($rows as $row) {
            $flags = [];
            if ($row['cheaper']) $flags[] = 'цена ниже предыдущего уровня';
            if ($row['xp_jump']) $flags[] = 'опыт отличается в 10 раз или больше';
            if ($flags) {
                ++$candidates;
                echo "$table #{$row['id']} (ур. {$row['level']}): ".implode(', ', $flags)."\n";
            }
        }
        echo "$table: проверено $rows->num_rows, кандидатов $candidates\n";
    }
    $db->commit();
    echo "Расхождений с утверждёнными описаниями: $issues\n";
    exit($issues ? 1 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, "Не удалось прочитать справочники. Проверьте подключение и схему.\n");
    exit(2);
}
