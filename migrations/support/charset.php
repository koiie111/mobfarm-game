<?php
// Общая реализация миграций DB-03.02 и DB-03.03.
// DDL не транзакционен. До запуска нужны остановка записи и проверенный бэкап.
return function (mysqli $db, array $sourceCharsets, array $encodingMap = []): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $quote = static fn(string $s): string => '`' . str_replace('`', '``', $s) . '`';
    $literal = static fn(string $s): string => "'" . $db->real_escape_string($s) . "'";
    if (getenv('MIGRATION_CHARSET_BACKUP_VERIFIED') !== '1') {
        throw new RuntimeException('DB-03.02: остановите запись, проверьте восстановление бэкапа и задайте MIGRATION_CHARSET_BACKUP_VERIFIED=1.');
    }
    $marker = 'db03_charset_conversion_in_progress';
    if ($db->execute_query('SELECT 1 FROM schema_migrations WHERE version = ?', [$marker])->num_rows > 0) {
        throw new RuntimeException('DB-03: предыдущая миграция не завершена; восстановите проверенный бэкап до повторного запуска.');
    }
    $tables = $db->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetch_all(MYSQLI_ASSOC);
    $plans = [];
    $usedMap = [];
    foreach ($tables as $table) {
        $name = $table['TABLE_NAME'];
        $qTable = $quote($name);
        $columns = $db->execute_query('SELECT COLUMN_NAME, COLUMN_TYPE, DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME,
            CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$name])->fetch_all(MYSQLI_ASSOC);
        $indexes = $db->execute_query('SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, EXPRESSION
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$name])->fetch_all(MYSQLI_ASSOC);
        $indexed = [];
        $unique = [];
        foreach ($indexes as $index) {
            if ($index['COLUMN_NAME'] !== null) {
                $indexed[$index['COLUMN_NAME']] = true;
            }
            if ((int)$index['NON_UNIQUE'] === 0) {
                $unique[$index['INDEX_NAME']][] = $index;
            }
        }
        $changes = [];
        $binaryChanges = [];
        foreach ($columns as $column) {
            if (!in_array($column['CHARACTER_SET_NAME'], $sourceCharsets, true)
                || $column['COLLATION_NAME'] === 'utf8mb4_unicode_ci') {
                continue;
            }
            if ($column['EXTRA'] !== '') {
                throw new RuntimeException("DB-03.02: особое определение $name.{$column['COLUMN_NAME']}; требуется ручная проверка.");
            }
            $mode = 'standard';
            if (in_array($column['CHARACTER_SET_NAME'], ['cp1251', 'latin1'], true)) {
                $key = $name . '.' . $column['COLUMN_NAME'];
                $col = $quote($column['COLUMN_NAME']);
                $nonAscii = $db->query("SELECT 1 FROM $qTable WHERE $col IS NOT NULL AND CAST(CONVERT($col USING ascii) AS BINARY) <> CAST($col AS BINARY) LIMIT 1")->num_rows > 0;
                $mode = $encodingMap[$key] ?? ($nonAscii ? null : 'standard');
                if (array_key_exists($key, $encodingMap)) {
                    $usedMap[$key] = true;
                }
                if (!in_array($mode, ['standard', 'binary'], true)) {
                    throw new RuntimeException("DB-03.03: требуется явное решение standard или binary для $key; исходные таблицы не менялись.");
                }
                if ($mode === 'standard' && $nonAscii) {
                    $charset = $column['CHARACTER_SET_NAME']; // Только cp1251 или latin1 из проверенного списка выше.
                    $bad = $db->query("SELECT 1 FROM $qTable WHERE $col IS NOT NULL AND CAST(CONVERT(CONVERT($col USING utf8mb4) USING $charset) AS BINARY) <> CAST($col AS BINARY) LIMIT 1");
                    if ($bad->num_rows > 0 || $db->warning_count !== 0) {
                        throw new RuntimeException("DB-03.03: не все байты $key переживают стандартное преобразование; исходные таблицы не менялись.");
                    }
                }
                if ($mode === 'binary') {
                    if (isset($indexed[$column['COLUMN_NAME']]) || !in_array($column['DATA_TYPE'], ['varchar', 'text', 'mediumtext', 'longtext', 'tinytext'], true)) {
                        throw new RuntimeException("DB-03.03: binary не поддерживается для индексированного или особого столбца $key.");
                    }
                    if ($column['COLUMN_DEFAULT'] !== null && preg_match('/[^\x00-\x7f]/', $column['COLUMN_DEFAULT'])) {
                        throw new RuntimeException("DB-03.03: не-ASCII default $key требует ручной проверки.");
                    }
                    $bad = $db->query("SELECT 1 FROM $qTable WHERE $col IS NOT NULL AND CAST(CONVERT(CAST($col AS BINARY) USING utf8mb4) AS BINARY) <> CAST($col AS BINARY) LIMIT 1");
                    if ($bad->num_rows > 0 || $db->warning_count !== 0) {
                        throw new RuntimeException("DB-03.03: байты $key не являются корректным UTF-8; исходные таблицы не менялись.");
                    }
                    $binaryType = match ($column['DATA_TYPE']) {
                        'tinytext' => 'tinyblob', 'mediumtext' => 'mediumblob', 'longtext' => 'longblob', default => 'blob',
                    };
                    $binary = 'MODIFY COLUMN ' . $col . ' ' . $binaryType . ($column['IS_NULLABLE'] === 'YES' ? ' NULL' : ' NOT NULL');
                    if ($column['COLUMN_DEFAULT'] !== null) {
                        $binary .= ' DEFAULT (' . $literal($column['COLUMN_DEFAULT']) . ')';
                    } elseif ($column['IS_NULLABLE'] === 'YES') {
                        $binary .= ' DEFAULT NULL';
                    }
                    if ($column['COLUMN_COMMENT'] !== '') {
                        $binary .= ' COMMENT ' . $literal($column['COLUMN_COMMENT']);
                    }
                    $binaryChanges[] = $binary;
                }
            }
            $type = $column['COLUMN_TYPE'];
            $toText = $column['DATA_TYPE'] === 'varchar' && (int)$column['CHARACTER_MAXIMUM_LENGTH'] > 255
                && !isset($indexed[$column['COLUMN_NAME']]);
            if ($toText) {
                $maxBytes = (int)$column['CHARACTER_MAXIMUM_LENGTH'] * 4;
                $type = $maxBytes <= 65535 ? 'text' : ($maxBytes <= 16777215 ? 'mediumtext' : 'longtext');
            }
            // Для TEXT предел задан в байтах, не в символах. При конвертации одного
            // исходного байта cp1251/latin1 может получиться до четырёх байтов UTF-8.
            if ($mode === 'standard' && in_array($column['CHARACTER_SET_NAME'], ['cp1251', 'latin1'], true)) {
                $type = match ($column['DATA_TYPE']) {
                    'tinytext' => 'text', 'text' => 'mediumtext', 'mediumtext' => 'longtext', default => $type,
                };
                if ($column['DATA_TYPE'] === 'longtext') {
                    $col = $quote($column['COLUMN_NAME']);
                    $tooLong = $db->query("SELECT 1 FROM $qTable WHERE OCTET_LENGTH(CONVERT($col USING utf8mb4)) > 4294967295 LIMIT 1");
                    if ($tooLong->num_rows > 0 || $db->warning_count !== 0) {
                        throw new RuntimeException("DB-03.03: значение $name.{$column['COLUMN_NAME']} не помещается в LONGTEXT после преобразования.");
                    }
                }
            }
            $sql = 'MODIFY COLUMN ' . $quote($column['COLUMN_NAME']) . ' ' . $type . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
            $sql .= $column['IS_NULLABLE'] === 'YES' ? ' NULL' : ' NOT NULL';
            if ($column['COLUMN_DEFAULT'] !== null) {
                $value = $literal($column['COLUMN_DEFAULT']);
                $isText = in_array($type, ['tinytext', 'text', 'mediumtext', 'longtext'], true);
                $sql .= ' DEFAULT ' . ($isText ? "($value)" : $value);
            } elseif ($column['IS_NULLABLE'] === 'YES') {
                $sql .= ' DEFAULT NULL';
            }
            if ($column['COLUMN_COMMENT'] !== '') {
                $sql .= ' COMMENT ' . $literal($column['COLUMN_COMMENT']);
            }
            $changes[$column['COLUMN_NAME']] = $sql;
        }
        $defaultChange = false;
        foreach ($sourceCharsets as $charset) {
            $defaultChange = $defaultChange || (str_starts_with((string)$table['TABLE_COLLATION'], $charset . '_')
                && $table['TABLE_COLLATION'] !== 'utf8mb4_unicode_ci');
        }
        if (!$changes && !$defaultChange) {
            continue;
        }
        foreach ($unique as $indexName => $parts) {
            $touches = false;
            foreach ($parts as $part) {
                if ($part['COLUMN_NAME'] === null) {
                    throw new RuntimeException("DB-03.02: функциональный уникальный индекс $name.$indexName требует ручной проверки.");
                }
                $touches = $touches || isset($changes[$part['COLUMN_NAME']]);
            }
            if (!$touches) {
                continue;
            }
            $group = [];
            $where = [];
            foreach ($parts as $part) {
                $col = $part['COLUMN_NAME'];
                $expr = $quote($col);
                $where[] = "$expr IS NOT NULL";
                if ($part['SUB_PART'] !== null) {
                    $expr = 'LEFT(' . $expr . ', ' . (int)$part['SUB_PART'] . ')';
                }
                if (isset($changes[$col])) {
                    $expr = "CONVERT($expr USING utf8mb4) COLLATE utf8mb4_unicode_ci";
                }
                $group[] = $expr;
            }
            $query = "SELECT 1 FROM $qTable WHERE " . implode(' AND ', $where) . ' GROUP BY ' . implode(', ', $group) . ' HAVING COUNT(*) > 1 LIMIT 1';
            if ($db->query($query)->num_rows !== 0) {
                throw new RuntimeException("DB-03.02: конфликт уникального индекса $name.$indexName при utf8mb4_unicode_ci; схема не менялась.");
            }
        }
        $clauses = array_values($changes);
        if ($defaultChange) {
            $clauses[] = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
        }
        $plans[$name] = ['binary' => implode(', ', $binaryChanges), 'final' => implode(', ', $clauses)];
    }
    foreach ($encodingMap as $key => $mode) {
        if (!is_string($key) || !isset($usedMap[$key]) || !in_array($mode, ['standard', 'binary'], true)) {
            throw new RuntimeException('DB-03.03: карта содержит неизвестный столбец или способ преобразования.');
        }
    }
    // Проверяем ограничения размера строк и корректность DDL для ВСЕХ таблиц до изменения любой из них.
    foreach ($plans as $name => $plan) {
        $temp = $quote('db03_' . bin2hex(random_bytes(8)));
        $db->query('CREATE TEMPORARY TABLE ' . $temp . ' LIKE ' . $quote($name));
        try {
            if ($plan['binary'] !== '') {
                $db->query("ALTER TABLE $temp {$plan['binary']}");
                if ($db->warning_count !== 0) {
                    throw new RuntimeException('Пробный binary ALTER вызвал предупреждения.');
                }
            }
            $db->query("ALTER TABLE $temp {$plan['final']}");
            if ($db->warning_count !== 0) {
                throw new RuntimeException("Пробный ALTER вызвал предупреждения (в том числе возможно усечение индекса).");
            }
        } catch (Throwable $e) {
            throw new RuntimeException("DB-03.02: проверка схемы $name не прошла; исходные таблицы не менялись: " . $e->getMessage(), 0, $e);
        } finally {
            $db->query("DROP TEMPORARY TABLE $temp");
        }
    }
    if ($plans) {
        $db->execute_query('INSERT INTO schema_migrations (version) VALUES (?)', [$marker]);
    }
    foreach ($plans as $name => $plan) {
        echo "  $name: перевод в utf8mb4\n";
        if ($plan['binary'] !== '') {
            $db->query('ALTER TABLE ' . $quote($name) . ' ' . $plan['binary']);
            if ($db->warning_count !== 0) {
                throw new RuntimeException("DB-03: предупреждение при binary ALTER $name; восстановите бэкап.");
            }
        }
        $db->query('ALTER TABLE ' . $quote($name) . ' ' . $plan['final']);
        if ($db->warning_count !== 0) {
            throw new RuntimeException("DB-03: предупреждение при ALTER $name; восстановите бэкап.");
        }
    }
    if ($plans) {
        $db->execute_query('DELETE FROM schema_migrations WHERE version = ?', [$marker]);
    }
};
