<?php
// Проверка выполняется сразу после reset-test, до HTTP-запросов с побочными эффектами.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
$db->set_charset('utf8mb4');
$source = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
$source->set_charset('utf8mb4');
function fixture_check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
$seed = file_get_contents(__DIR__ . '/../tests/fixtures/seed.sql');
fixture_check(strlen($seed) <= 2 * 1024 * 1024, 'Размер seed больше 2 МиБ');
fixture_check(!preg_match('/@(mail|yandex|gmail|bk|list|inbox)\./i', $seed), 'В seed найден личный email');
$users = $db->query('SELECT id,nick,password,email,ip,browser,contacts,icq,skype,name,city,autologin,tel,famil,strana,obo,nick_pet,level,status,dostup,conveyor,conveyor2,gardener FROM kolhoz_user ORDER BY id')->fetch_all(MYSQLI_ASSOC);
fixture_check(array_column($users, 'nick') === ['t_admin', 't_novice', 't_mid', 't_rich'], 'Состав игроков изменился');
foreach ($users as $user) {
    fixture_check($user['password'] === md5('test') && $user['email'] === $user['nick'] . '@example.test', 'Неверные тестовые реквизиты');
    foreach (['ip', 'browser', 'contacts', 'icq', 'skype', 'name', 'city', 'autologin', 'tel', 'famil', 'strana', 'obo', 'nick_pet'] as $field) {
        fixture_check($user[$field] === '', 'Не очищено личное поле: ' . $field);
    }
}
fixture_check($users[0]['status'] === '3' && $users[0]['dostup'] === '1', 'Нет администратора');
fixture_check((int)$users[1]['level'] === 1 && (int)$users[2]['level'] === 35, 'Неверные уровни');
fixture_check((int)$users[2]['conveyor'] === 1 && (int)$users[2]['conveyor2'] === 0 && $users[2]['gardener'] === '3', 'Нет состояния для BUG-01/BUG-07');
foreach (['kolhoz_ground', 'kolhoz_petground', 'kolhoz_treeground', 'kolhoz_pond', 'kolhoz_polka2'] as $table) {
    $count = $db->execute_query('SELECT COUNT(*) FROM `' . $table . '` WHERE id_user=?', [3])->fetch_row()[0];
    fixture_check((int)$count >= 2, 'Нет тестовых объектов: ' . $table);
}
fixture_check((int)$db->query('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user=3')->fetch_row()[0] === 1, 'Нет членства в колхозе');
// Вне списка справочников допустимы только явно созданные синтетические строки.
$catalogs = ['kolhoz_plant', 'kolhoz_plant2', 'kolhoz_plant_sh', 'kolhoz_pet',
    'kolhoz_tree', 'kolhoz_soil', 'kolhoz_soil2', 'kolhoz_soil_sh', 'kolhoz_fish',
    'kolhoz_level', 'kolhoz_gift', 'kolhoz_gift_cat', 'kolhoz_smiles', 'chat_vopros',
    'kolhoz_korm', 'kolhoz_works', 'kolhoz_food', 'kolhoz_factories', 'adminka'];
$allowed = array_merge($catalogs, ['kolhoz_user', 'kolhoz_collective', 'kolhoz_collective_user', 'kolhoz_collective_gos', 'kolhoz_ground', 'kolhoz_petground', 'kolhoz_treeground', 'kolhoz_polka2', 'kolhoz_pond']);
$tables = array_column($db->query('SHOW TABLES')->fetch_all(), 0);
fixture_check($tables === array_column($source->query('SHOW TABLES')->fetch_all(), 0), 'Состав таблиц отличается от исходной схемы');
foreach ($catalogs as $table) {
    fixture_check($db->query('SELECT * FROM `' . $table . '` ORDER BY id')->fetch_all(MYSQLI_ASSOC)
        === $source->query('SELECT * FROM `' . $table . '` ORDER BY id')->fetch_all(MYSQLI_ASSOC), 'Справочник отличается: ' . $table);
}
foreach ($tables as $table) {
    if (!in_array($table, $allowed, true)) {
        fixture_check((int)$db->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`')->fetch_row()[0] === 0, 'Неожиданные данные: ' . $table);
    }
}
echo "OK: анонимные игроки, объекты, членство и пустые таблицы игровых данных\n";
