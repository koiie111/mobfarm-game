<?php
// Реальный обработчик и финансовый helper с устаревшим снимком; таблица видна только этому соединению.
$root = dirname(__DIR__, 3);
require $root . '/tests/Support/test_db_guard.php';
require $root . '/inc/db.php';
require $root . '/inc/lib/wallet.php';
require $root . '/inc/functions.php';
db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');

$dir = sys_get_temp_dir() . '/mobfarm-shop-' . bin2hex(random_bytes(8));
mkdir($dir . '/inc', 0777, true);
symlink($root . '/inc/lib', $dir . '/inc/lib');
file_put_contents($dir . '/inc/foot.php', '<?php');
chdir($dir);

$columns = ['flowerbed', 'inkubator', 'fooder2', 'conveyor2', 'sponder', 'catchfish', 'cultivator', 'cultivator2',
    'seeder', 'seeder2', 'harvester', 'harvester2', 'irregate', 'soiler', 'conveyor', 'fooder',
    'cultivator_sh', 'seeder_sh', 'harvester_sh', 'irregate_sh', 'soiler_sh',
    'cultivator_f', 'seeder_f', 'harvester_f', 'irregate_f', 'soiler_f',
    'gardener', 'garden_time', 'trofim', 'trofim_time', 'workman', 'workman_time'];
$defs = implode(', ', array_map(static fn($column) => "`$column` INT NOT NULL DEFAULT 0", $columns));
db_query("CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, rubies VARCHAR(100) NOT NULL, $defs) ENGINE=InnoDB");
db_query("INSERT INTO kolhoz_user (id, rubies) VALUES (2, '100000')");
$ku = db_row('SELECT * FROM kolhoz_user WHERE id = 2');
$GLOBALS['ku'] =& $ku;
// Конкурирующая операция уже потратила рубины после загрузки снимка.
db_query("UPDATE kolhoz_user SET rubies = '0' WHERE id = 2");
$before = db_row('SELECT * FROM kolhoz_user WHERE id = 2');
$shop = $argv[1];
$_GET = ['shop' => $shop];
$actions = ['workman' => 'workmaner', 'trofim' => 'trofimok', 'gardener' => 'guardok'];
if (isset($actions[$shop])) {
    $_GET += ['sell' => '1', 'tim' => '1', $actions[$shop] => '1'];
} else {
    $_GET += ['level' => '1', 'ok' => '1'];
}
session_start();
require_once $root.'/inc/lib/action_token.php';
db_query('CREATE TEMPORARY TABLE kolhoz_action_claim (token_hash BINARY(32) PRIMARY KEY,user_id INT NOT NULL,scope VARCHAR(128) NOT NULL,expires INT NOT NULL) ENGINE=InnoDB');
$scope=isset($actions[$shop]) ? 'shop_hire:'.$shop.':1:1' : 'shop_upgrade:'.$shop.':0';
$_GET['once']=action_token_issue(2,$scope);
$time = 1700000000;
function csrf_check(): void {}
function csrf_q(): string { return ''; }

ob_start();
register_shutdown_function(static function () use ($dir, $before): void {
    ob_end_clean();
    $after = db_row('SELECT * FROM kolhoz_user WHERE id = 2');
    unlink($dir . '/inc/foot.php');
    unlink($dir . '/inc/lib');
    rmdir($dir . '/inc');
    rmdir($dir);
    echo json_encode(['before' => $before, 'after' => $after,
        'shortage' => $_SESSION['no_rubies'] ?? null, 'status' => http_response_code() ?: 200], JSON_THROW_ON_ERROR);
});
include $root . '/inc/shop.php';
