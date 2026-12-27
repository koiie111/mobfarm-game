<?php
namespace ShopHireHarness {
    function action_token_consume_tx($uid,$scope,$token): bool { return true; } function action_token_issue($uid,$scope): string { return 'synthetic'; }
    function csrf_check() {} function csrf_q() { return ''; } function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100), `gardener` INT, `garden_time` INT, `trofim` INT, `trofim_time` INT, `workman` INT, `workman_time` INT) ENGINE=InnoDB');
    $time=time(); $now=$time; \db_exec("INSERT INTO `kolhoz_user` VALUES (3,'100',1,?,1,?,1,?)",[$time+1000,$time+1000,$time+1000]);
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? 'gardener';
    $type=str_starts_with($mode,'trofim')?'trofim':(str_starts_with($mode,'workman')?'workman':'gardener');
    $column=$type==='gardener'?'garden_time':$type.'_time';
    \db_exec("UPDATE `kolhoz_user` SET `$column`=? WHERE `id`=3",[$time+3000]);
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    if (str_contains($mode,'fail')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `hire_limit` CHECK (`$column` <= ".($time+3000).")");
    $action=$type==='gardener'?'guardok':($type==='trofim'?'trofimok':'workmaner'); $_GET=['shop'=>$type,'sell'=>1,'tim'=>1,$action=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/shop.php');
    $source=str_replace("require_once 'inc/lib/shop_economy.php';", 'require_once '.var_export(realpath(__DIR__.'/../../../inc/lib/shop_economy.php'), true).';', $source);
    $source=str_replace("include_once 'inc/foot.php';",'', $source);
    // Успешная покупка завершает запрос сразу после Location.
    ob_start();
    register_shutdown_function(static function () use ($column, $now): void {
        ob_end_clean();
        echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),(string)((int)\db_val("SELECT `$column` FROM `kolhoz_user` WHERE `id`=3")-$now)]);
    });
    try { eval('namespace ShopHireHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
