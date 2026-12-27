<?php
// Перед DDL проверяем уникальность по текущей collation; данные игроков не меняем.
return function (mysqli $db): void {
    $duplicates = $db->query('SELECT 1 FROM `kolhoz_user` GROUP BY `nick` HAVING COUNT(*) > 1 LIMIT 1');
    if (!$duplicates instanceof mysqli_result) {
        throw new RuntimeException('Не удалось проверить уникальность ников.');
    }
    if ($duplicates->num_rows > 0) {
        throw new RuntimeException('Есть дубликаты ников: SEC-02 требует решения владельца до миграции.');
    }
    if (!$db->query('ALTER TABLE `kolhoz_user` MODIFY `password` VARCHAR(255) NOT NULL')) {
        throw new RuntimeException('Не удалось расширить колонку пароля.');
    }
    $indexes = $db->query("SHOW INDEX FROM `kolhoz_user` WHERE Key_name = 'unique_nick'");
    if (!$indexes instanceof mysqli_result) {
        throw new RuntimeException('Не удалось проверить индекс ников.');
    }
    if ($indexes->num_rows === 0 && !$db->query('ALTER TABLE `kolhoz_user` ADD UNIQUE KEY `unique_nick` (`nick`)')) {
        throw new RuntimeException('Не удалось создать уникальный индекс ников.');
    }
};
