<?php
include_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../inc/bootstrap.php';
bootstrap_cli();

// InnoDB: OPTIMIZE перестраивает таблицу. Обновляем только статистику.
foreach (db_all("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
    $table = str_replace('`', '``', (string)reset($row));
    // Даже при успешном SQL-запросе сервер может сообщить об ошибке в результате.
    foreach (db_all("ANALYZE TABLE `$table`") as $status) {
        if (strtolower((string)$status['Msg_type']) === 'error') {
            throw new RuntimeException('Ошибка обновления статистики.');
        }
    }
}
