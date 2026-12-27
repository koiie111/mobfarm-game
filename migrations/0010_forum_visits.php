<?php
// DB-08: перенос отметок при остановленной записи форума. Исходный CSV не удаляется.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $version = '0010_forum_visits.php';
    if ($db->execute_query('SELECT 1 FROM schema_migrations WHERE version = ?', [$version])->num_rows > 0) {
        return; // После запуска приложения старый CSV больше не источник истины.
    }
    if (getenv('MIGRATION_FORUM_WRITES_STOPPED') !== '1') {
        throw new RuntimeException('DB-08: остановите запись форума и задайте MIGRATION_FORUM_WRITES_STOPPED=1 до backfill.');
    }
    // Два прохода: сначала проверяем все токены, затем переносим; ошибочные данные не печатаем.
    $scan = static function (callable $consume) use ($db): void {
        $lastId = 0;
        while (true) {
            $result = $db->execute_query('SELECT id, visit FROM kolhoz_forum WHERE id > ? ORDER BY id LIMIT 1', [$lastId]);
            $row = $result->fetch_assoc();
            $result->free();
            if ($row === null) {
                break;
            }
            $lastId = (int)$row['id'];
            $users = [];
            foreach (explode(',', (string)($row['visit'] ?? '')) as $value) {
                $value = trim($value);
                if ($value === '') {
                    continue;
                }
                if (!preg_match('/^[0-9]+$/D', $value) || strlen(ltrim($value, '0')) > 10
                    || (float)$value > 2147483647) {
                    throw new RuntimeException("DB-08: некорректная отметка в форуме $lastId; исходный CSV не изменён.");
                }
                $id = (int)$value;
                if ($id > 0) {
                    $users[$id] = $id;
                }
            }
            $consume($lastId, array_values($users));
        }
    };
    $scan(static function (int $forumId, array $users): void {});
    $db->query("CREATE TABLE IF NOT EXISTS kolhoz_forum_visit (
        id_forum INT NOT NULL,
        id_user INT NOT NULL,
        PRIMARY KEY (id_forum, id_user),
        CONSTRAINT db08_forum_visit_forum FOREIGN KEY (id_forum) REFERENCES kolhoz_forum(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $cols = $db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit' ORDER BY ORDINAL_POSITION")->fetch_all(MYSQLI_ASSOC);
    if (count($cols) !== 2 || array_column($cols, 'COLUMN_NAME') !== ['id_forum', 'id_user']
        || array_column($cols, 'COLUMN_TYPE') !== ['int', 'int']
        || array_column($cols, 'IS_NULLABLE') !== ['NO', 'NO']
        || array_column($cols, 'COLUMN_KEY') !== ['PRI', 'PRI']) {
        throw new RuntimeException('DB-08: существующая таблица kolhoz_forum_visit имеет неожиданную структуру.');
    }
    $primary = $db->query("SELECT COLUMN_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit' AND INDEX_NAME='PRIMARY'
        ORDER BY SEQ_IN_INDEX")->fetch_all(MYSQLI_NUM);
    $engine = $db->query("SELECT ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit'")->fetch_row();
    if (array_column($primary, 0) !== ['id_forum', 'id_user'] || $engine[0] !== 'InnoDB') {
        throw new RuntimeException('DB-08: неверный первичный ключ или движок таблицы посещений.');
    }
    $fk = $db->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS r
        JOIN information_schema.KEY_COLUMN_USAGE k ON k.CONSTRAINT_SCHEMA=r.CONSTRAINT_SCHEMA
            AND k.TABLE_NAME=r.TABLE_NAME AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME
        WHERE r.CONSTRAINT_SCHEMA=DATABASE() AND r.TABLE_NAME='kolhoz_forum_visit'
        AND r.REFERENCED_TABLE_NAME='kolhoz_forum' AND r.DELETE_RULE='CASCADE'
        AND k.COLUMN_NAME='id_forum' AND k.REFERENCED_COLUMN_NAME='id'")->fetch_row();
    if ((int)$fk[0] !== 1) {
        throw new RuntimeException('DB-08: отсутствует ожидаемая каскадная связь с форумом.');
    }
    $constraints = $db->query("SELECT
        (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit') AS foreign_keys,
        (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit' AND CONSTRAINT_TYPE='CHECK') AS checks,
        (SELECT COUNT(DISTINCT INDEX_NAME) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_forum_visit' AND NON_UNIQUE=0 AND INDEX_NAME<>'PRIMARY') AS unique_indexes,
        (SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='kolhoz_forum_visit') AS triggers")->fetch_assoc();
    if ((int)$constraints['foreign_keys'] !== 1 || (int)$constraints['checks'] !== 0
        || (int)$constraints['unique_indexes'] !== 0 || (int)$constraints['triggers'] !== 0) {
        throw new RuntimeException('DB-08: таблица посещений имеет неожиданные ограничения или триггеры.');
    }
    $written = 0;
    $scan(static function (int $forumId, array $users) use ($db, &$written): void {
        foreach (array_chunk($users, 250) as $chunk) {
            $values = [];
            $params = [];
            foreach ($chunk as $userId) {
                $values[] = '(?,?)';
                $params[] = $forumId;
                $params[] = $userId;
            }
            $db->execute_query('INSERT INTO kolhoz_forum_visit (id_forum,id_user) VALUES ' . implode(',', $values) . ' ON DUPLICATE KEY UPDATE id_user=id_user', $params);
            if ($db->warning_count !== 0) {
                throw new RuntimeException('DB-08: предупреждение при переносе отметок; остановите запись и проверьте данные.');
            }
            $written += $db->affected_rows;
        }
    });
    echo "  DB-08: перенесено отметок: $written; исходный CSV сохранён\n";
};
