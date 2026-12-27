<?php
namespace ShopUpgradeHarness {
    function action_token_consume_tx($uid,$scope,$token): bool { return true; } function action_token_issue($uid,$scope): string { return 'synthetic'; }
    function csrf_check() {} function csrf_q() { return ''; } function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100), `flowerbed` INT, `cultivator_f` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'1000',0,0)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? '';
    if ($mode === 'stale') \db_query('UPDATE `kolhoz_user` SET `flowerbed`=1 WHERE `id`=3');
    if ($mode === 'low') \db_query("UPDATE `kolhoz_user` SET `rubies`='5' WHERE `id`=3");
    if ($mode === 'fail') \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `shop_upgrade_limit` CHECK (`flowerbed`=0)');
    $_GET=['shop'=>$mode === 'fish' ? 'f_cultivator' : 'flowerbed','level'=>1,'ok'=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/shop.php');
    $source=str_replace("require_once 'inc/lib/shop_economy.php';", 'require_once '.var_export(realpath(__DIR__.'/../../../inc/lib/shop_economy.php'), true).';', $source);
    $source=str_replace("include_once 'inc/foot.php';",'', $source);
    // Успешная покупка завершает запрос сразу после Location.
    ob_start();
    register_shutdown_function(static function (): void {
        ob_end_clean();
        echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `flowerbed` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `cultivator_f` FROM `kolhoz_user` WHERE `id`=3')]);
    });
    try { eval('namespace ShopUpgradeHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
