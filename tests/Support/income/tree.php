<?php
namespace TreeIncomeHarness {
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; } function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `umoney` BIGINT, `conveyor2` INT, `vetriak_time` INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_treeground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `time_money` INT, `time_money2` INT, `last_rf` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_tree` (`id` INT PRIMARY KEY, `money` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `money` BIGINT, `nalog` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_collective_cash` (`id_user` INT, `id_collective` INT, `count` BIGINT, `type` ENUM('rubies','money'), `time` INT) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100',0,1,0)"); \db_query('INSERT INTO `kolhoz_treeground` VALUES (1,3,5,0,18000,0),(2,3,5,0,10800,0)');
    \db_query('INSERT INTO `kolhoz_tree` VALUES (5,100)'); \db_query('INSERT INTO `kolhoz_collective` VALUES (7,1000,10)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=\db_row('SELECT * FROM `kolhoz_collective` WHERE `id`=7'); $GLOBALS['mc'] =& $mc;
    $mode=$argv[1] ?? ''; if (str_contains($mode,'taxfail')) \db_query('ALTER TABLE `kolhoz_collective` ADD CONSTRAINT `income_limit` CHECK (`money`<=1000)');
    if (str_contains($mode,'fraction')) { \db_query("UPDATE `kolhoz_user` SET `money`='100.5' WHERE `id`=3"); \db_query('UPDATE `kolhoz_tree` SET `money`=101 WHERE `id`=5'); $conveyor_act2=25; }
    if (str_contains($mode,'timefail')) \db_query('ALTER TABLE `kolhoz_treeground` ADD CONSTRAINT `tree_time_limit` CHECK (`id`=2 OR `time_money2`>=18000)');
    if (str_contains($mode,'logfail')) \db_query('ALTER TABLE `kolhoz_collective_cash` ADD CONSTRAINT `tree_log_limit` CHECK (`count`<10)');
    $time=time(); $action=str_starts_with($mode,'all')?'t_money_all':'t_money'; $parameter=str_starts_with($mode,'all')?'money_all':'money'; $_GET=['mytreefarm'=>1,$parameter=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/'.$action.'.php');
    ob_start(); register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `umoney` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `money` FROM `kolhoz_collective` WHERE `id`=7'),\db_val('SELECT `time_money2` FROM `kolhoz_treeground` WHERE `id`=1'),\db_val('SELECT `time_money2` FROM `kolhoz_treeground` WHERE `id`=2'),\db_val('SELECT COUNT(*) FROM `kolhoz_collective_cash`')]); });
    try { eval('namespace TreeIncomeHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
