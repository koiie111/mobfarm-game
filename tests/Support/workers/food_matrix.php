<?php
namespace FoodMatrixHarness;

require dirname(__DIR__) . '/test_db_guard.php';
require __DIR__ . '/../../../inc/db.php';
require __DIR__ . '/../../../inc/lib/wallet.php';
require_once __DIR__ . '/../../../inc/lib/experience.php';

// Заглушка отделяет экономику кормления от внешней колхозной награды.
function update_mc($amount): void
{
    $GLOBALS['food_calls'][] = $amount;
}

$config = json_decode(base64_decode($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$domain = $config['domain'];
if (!in_array($domain, ['pet', 'tree'], true)) {
    throw new \RuntimeException('Неверный тестовый домен');
}
\db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
$ground = 'kolhoz_' . $domain . 'ground';
$catalog = 'kolhoz_' . $domain;
\db_exec('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `fooder` INT, `kormer` INT, `udob` INT, `rating` DECIMAL(65,6)) ENGINE=InnoDB');
\db_exec("CREATE TEMPORARY TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `level` INT, `time` INT) ENGINE=InnoDB");
\db_exec("CREATE TEMPORARY TABLE `$catalog` (`id` INT PRIMARY KEY, `rating` INT) ENGINE=InnoDB");
\db_exec('CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT PRIMARY KEY, `id_user` INT, `count` INT) ENGINE=InnoDB');
\db_exec('INSERT INTO `kolhoz_user` VALUES (3,?,10,20,1000),(4,1,30,40,2000)', [$config['fooder'] ?? 1]);
\db_exec("INSERT INTO `$catalog` VALUES (5,2)");
foreach ($config['grounds'] as $row) {
    \db_exec("INSERT INTO `$ground` VALUES (?,?,?,?,?)", $row);
}
foreach ($config['stocks'] as $row) {
    \db_exec('INSERT INTO `kolhoz_warehouse` VALUES (?,?,?)', $row);
}
$source = file_get_contents(__DIR__ . '/../../../inc/lib/manual_' . $domain . '_food.php');
eval('declare(strict_types=1); namespace FoodMatrixHarness; ?>' . str_replace(['declare(strict_types=1);', "require_once __DIR__ . '/experience.php';"], '', $source));

function snapshot(string $ground): array
{
    return [
        'users' => \db_all('SELECT * FROM `kolhoz_user` ORDER BY `id`'),
        'grounds' => \db_all("SELECT * FROM `$ground` ORDER BY `id`"),
        'stocks' => \db_all('SELECT * FROM `kolhoz_warehouse` ORDER BY `id`'),
    ];
}

$before = snapshot($ground);
$failure = $config['failure'] ?? null;
// Отказ на второй порции или на финальном начислении: первая запись уже выполнена.
if ($failure === 'stock') {
    \db_exec('ALTER TABLE `kolhoz_warehouse` ADD CONSTRAINT `food_failure` CHECK (`count` >= 3)');
} elseif ($failure === 'rating') {
    \db_exec('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `food_failure` CHECK (`rating` <= 2000 AND (`id` != 3 OR `rating` = 1000))');
}
$action = __NAMESPACE__ . '\\manual_' . $domain . '_food';
$GLOBALS['food_calls'] = [];
$exception = false;
try {
    $result = $action(3, $config['single'] ? 1 : null, $config['single'] ? ($config['stockId'] ?? 1) : null, 1700000000, []);
} catch (\Throwable $e) {
    if (!$failure) throw $e;
    $exception = true;
    $result = null;
}
if (is_array($result)) $result[0] += 0;
$output = ['before' => $before, 'after' => snapshot($ground), 'result' => $result, 'exception' => $exception, 'calls' => $GLOBALS['food_calls']];
if ($failure) {
    $table = $failure === 'stock' ? 'kolhoz_warehouse' : 'kolhoz_user';
    \db_exec("ALTER TABLE `$table` DROP CHECK `food_failure`");
    $output['retry'] = $action(3, $config['single'] ? 1 : null, $config['single'] ? 1 : null, 1700000000, []);
    $output['retry'][0] += 0;
    $output['retried'] = snapshot($ground);
}
echo json_encode($output, JSON_THROW_ON_ERROR);
