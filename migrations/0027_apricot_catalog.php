<?php
// BUG-14 / Q-07: исправляем только подтверждённую цену стандартного абрикоса.
return function (mysqli $db): void {
    $previousMode = (new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table = $db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_tree'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE'] !== 'BASE TABLE' || $table['ENGINE'] !== 'InnoDB') throw new RuntimeException('BUG-14: требуется таблица kolhoz_tree InnoDB.');
        $db->begin_transaction();
        try {
            $rows = $db->execute_query('SELECT id,name,cena FROM kolhoz_tree WHERE id = ? OR name = ? FOR UPDATE', [1,'Абрикос'])->fetch_all(MYSQLI_ASSOC);
            if (count($rows) !== 1 || (int)$rows[0]['id'] !== 1 || $rows[0]['name'] !== 'Абрикос') throw new RuntimeException('BUG-14: справочник Абрикос не соответствует ожидаемой записи; данные не изменены.');
            $price = (string)$rows[0]['cena'];
            if ($price !== '100000' && $price !== '1000000') throw new RuntimeException('BUG-14: неожиданная цена абрикоса; данные не изменены.');
            if ($price === '1000000') {
                $db->execute_query('UPDATE kolhoz_tree SET cena = ? WHERE id = ? AND name = ? AND cena = ?', [100000,1,'Абрикос',1000000]);
                if ($db->affected_rows !== 1 || $db->warning_count) throw new RuntimeException('BUG-14: не удалось точно исправить цену абрикоса.');
            }
            $db->commit();
        } catch (Throwable $e) { $db->rollback(); throw $e; }
    } finally { mysqli_report($previousMode); }
};
