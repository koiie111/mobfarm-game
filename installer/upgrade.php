<?php
declare(strict_types=1);

// Никаких DDL/DML в исходной схеме. Все записи идут в текущую (новую) БД.
function upgrade_options(array $settings): array
{
    $source = setup_field('source', 64);
    setup_require((bool)preg_match('/\A[A-Za-z0-9_-]+\z/', $source)
        && strcasecmp($source, $settings['DB_NAME']) !== 0
        && !in_array(strtolower($source), ['mysql','sys','performance_schema','information_schema'], true),
        'Нужны разные базы на одном сервере. Проверьте имя старой базы.');
    foreach (['stopped','backup','uploads'] as $field) {
        setup_require(($_POST[$field] ?? '') === 'yes', 'Сначала остановите запись и проверьте копии базы и загрузок.');
    }
    $map = $_POST['encoding'] ?? '';
    setup_require(is_string($map) && strlen($map) < 32768, 'Проверьте карту кодировок.');
    $map = trim($map) ?: '{}';
    $values = json_decode($map);
    setup_require(is_object($values), 'Карта кодировок должна быть объектом JSON.');
    foreach ($values as $column => $value) {
        setup_require((bool)preg_match('/^\w+\.\w+$/D', $column) && in_array($value, ['standard', 'binary'], true),
            'Укажите standard или binary для каждой колонки.');
    }
    return [$source, $map];
}

function upgrade_save(array $state): void
{
    $data = json_encode($state, JSON_THROW_ON_ERROR);
    $tmp = __DIR__.'/state.tmp';
    setup_require(file_put_contents($tmp, $data, LOCK_EX) === strlen($data) && rename($tmp, __DIR__.'/state.json'),
        'Не удалось сохранить ход обновления. Проверьте свободное место и права.');
}

function upgrade_checksum(mysqli $db, string $table): string
{
    $value = $db->query("CHECKSUM TABLE $table EXTENDED")->fetch_row()[1];
    setup_require($value !== null, 'Не удалось проверить содержимое таблицы.');
    return (string)$value;
}

function upgrade_inventory(mysqli $db, string $source, array $files): array
{
    $tables = [];
    foreach ($db->query("SHOW FULL TABLES FROM `$source`")->fetch_all() as [$name,$type]) {
        setup_require($type === 'BASE TABLE' && (bool)preg_match('/^\w+$/D', $name),
            'Обнаружена нестандартная таблица или представление. Нужна проверка структуры.');
        $tables[] = $name;
    }
    sort($tables, SORT_STRING);
    setup_require(!array_diff(['kolhoz_user','kolhoz_ground','kolhoz_plant','kolhoz_warehouse','adminka'], $tables)
        && $db->query("SELECT 1 FROM `$source`.kolhoz_user LIMIT 1")->num_rows === 1,
        'В старой базе не найдены таблицы игры с игроками. Проверьте имя базы и права на чтение.');
    $versions = [];
    if (in_array('schema_migrations', $tables, true)) {
        $versions = array_column($db->query("SELECT version FROM `$source`.schema_migrations ORDER BY version")->fetch_all(), 0);
        setup_require($versions === array_slice(array_keys($files), 0, count($versions)),
            'Журнал старой игры содержит пропуски или неизвестные версии. Сверьте его с версией архива.');
    }
    return [$tables,$versions];
}

function upgrade_begin(mysqli $db, string $source, array $files, string $identity, array $versions): array
{
    $fk = $db->execute_query('SELECT CONSTRAINT_NAME,TABLE_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=?', [$source])->fetch_all();
    setup_require((!$fk || $fk === [['db08_forum_visit_forum','kolhoz_forum_visit']])
        && !$db->execute_query('SELECT 1 FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=? LIMIT 1', [$source])->num_rows
        && !$db->execute_query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND (GENERATION_EXPRESSION<>'' OR EXTRA LIKE '%INVISIBLE%') LIMIT 1", [$source])->num_rows,
        'У базы есть дополнительные связи, триггеры или особые поля. Проверьте их до переноса.');
    $marker = 'upgrade-'.bin2hex(random_bytes(32));
    setup_sql($db, $files[array_key_first($files)]);
    if ($versions) {
        $db->query("INSERT INTO schema_migrations(version,applied_at) SELECT version,applied_at FROM `$source`.schema_migrations");
    } else {
        $db->execute_query('INSERT INTO schema_migrations(version) VALUES (?)', [array_key_first($files)]);
    }
    $db->execute_query('INSERT INTO schema_migrations(version) VALUES (?)', [$marker]);
    $state = ['id'=>$identity, 'marker'=>$marker, 'checks'=>[], 'fk'=>(bool)$fk, 'ready'=>false];
    upgrade_save($state);
    return $state;
}

function upgrade_copy(mysqli $db, string $source, string $name): string
{
    $old = "`$source`.`$name`";
    $hash = upgrade_checksum($db, $old);
    if ($name === 'schema_migrations') return $hash;
    // CREATE LIKE не переносит текущее значение счётчика удалённых записей.
    $next = $db->execute_query('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?',
        [$source,$name])->fetch_row()[0];
    $db->query("CREATE TABLE `$name` LIKE $old");
    $db->query("INSERT INTO `$name` SELECT * FROM $old");
    setup_require(!$db->warning_count && upgrade_checksum($db, "`$name`") === $hash,
        'Копия таблицы отличается от исходной. Не переключайте сайт. Повторите перенос в новую пустую базу.');
    if ($next !== null && ctype_digit((string)$next)) $db->query("ALTER TABLE `$name` AUTO_INCREMENT=$next");
    return $hash;
}

function upgrade_verify(mysqli $db, string $source, array $checks): int
{
    foreach ($checks as $name=>$hash) {
        setup_require(upgrade_checksum($db, "`$source`.`$name`") === $hash,
            'Старая база изменилась во время обновления. Остановите запись и повторите перенос в другую пустую базу.');
    }
    $count = (int)$db->query("SELECT COUNT(*) FROM `$source`.kolhoz_user")->fetch_row()[0];
    setup_require($count === (int)$db->query('SELECT COUNT(*) FROM kolhoz_user')->fetch_row()[0]
        && !$db->query("SELECT 1 FROM `$source`.kolhoz_user s LEFT JOIN kolhoz_user d ON d.id=s.id
          WHERE d.id IS NULL OR NOT (BINARY d.password <=> BINARY s.password) OR d.status<>s.status
          OR d.money<>GREATEST(0,CAST(s.money AS DECIMAL(65,6))) OR d.rubies<>GREATEST(0,CAST(s.rubies AS DECIMAL(65,6))) LIMIT 1")->num_rows,
        'Не совпадают учётные записи или остатки валют. Оставьте прежний сайт и проверьте копию.');
    return $count;
}

function upgrade_step(mysqli $db, array $files, array $settings, array $options): array
{
    [$source,$map] = $options;
    $db->query("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', information_schema_stats_expiry=0");
    [$tables,$versions] = upgrade_inventory($db, $source, $files);
    $identity = hash('sha256', json_encode([$settings['DB_HOST'],$settings['DB_NAME'],$source,$tables,$versions,
        hash_file('sha256', __DIR__.'/files.json')], JSON_THROW_ON_ERROR));
    if (!$db->query('SHOW FULL TABLES')->num_rows) {
        $state = upgrade_begin($db, $source, $files, $identity, $versions);
    } else {
        $message = 'Выбрана занятая база или другой архив. Для обновления нужна отдельная пустая база.';
        setup_require(is_file(__DIR__.'/state.json'), $message);
        $state = json_decode(file_get_contents(__DIR__.'/state.json'), true, 512, JSON_THROW_ON_ERROR);
        setup_require(is_array($state) && ($state['id'] ?? '') === $identity
            && $db->execute_query('SELECT 1 FROM schema_migrations WHERE version=?', [$state['marker']])->num_rows === 1, $message);
    }
    $n = count($tables);
    $total = $n + count($files);
    if (count($state['checks']) < $n) {
        foreach (array_slice($tables, count($state['checks']), 12) as $name) {
            $state['checks'][$name] = upgrade_copy($db, $source, $name);
            upgrade_save($state);
        }
        $copied = count($state['checks']);
        return ['done'=>$copied,'total'=>$total,'message'=>"Скопировано таблиц: $copied из $n"];
    }
    if (!$state['ready']) {
        if ($state['fk']) {
            $db->query('ALTER TABLE kolhoz_forum_visit ADD CONSTRAINT db08_forum_visit_forum FOREIGN KEY (id_forum) REFERENCES kolhoz_forum(id) ON DELETE CASCADE');
        }
        $state['ready'] = true;
        upgrade_save($state);
    }
    $applied = setup_migrate($db, $files, $state['marker'], $map);
    $message = 'Обновления базы: '.$applied.' из '.count($files);
    if ($applied === count($files)) {
        $count = upgrade_verify($db, $source, $state['checks']);
        setup_finish($db, $state['marker'], $settings, null);
        $message .= ". Перенесено игроков: $count.";
    }
    return ['done'=>$n+$applied, 'total'=>$total, 'message'=>$message];
}
