<?php
namespace MineHarvestHarness {
    function action_token_consume_tx($uid, $scope, $token): bool { return true; }
    function passgen() { return 'test'; }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `magnet` INT, `cvest5` DECIMAL(65,0), `sadovod` INT, `cook_mas` INT, `energi` DECIMAL(65,2)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mine` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `bomb` TINYINT, `soil2` TINYINT, `time` INT UNSIGNED) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_quarry` (`id` INT PRIMARY KEY, `count` DECIMAL(65,6), `time_soil2` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_storage` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `count` DECIMAL(65,0), `arena` TINYINT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,99,1,200,300,300,10.00)");
    \db_query('INSERT INTO `kolhoz_mine` VALUES (1,3,7,1,0,0),(2,3,7,1,0,0)');
    \db_query('INSERT INTO `kolhoz_quarry` VALUES (7,10,600)'); \db_query('INSERT INTO `kolhoz_storage` VALUES (1,3,7,100,0)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? ''; $time=time();
    \db_query('UPDATE `kolhoz_user` SET `cvest5`=230, `sadovod`=370, `cook_mas`=400, `energi`=9.80 WHERE `id`=3');
    \db_query('UPDATE `kolhoz_storage` SET `count`=150 WHERE `id`=1');
    if ($mode === 'no_stock') \db_query('DELETE FROM `kolhoz_storage` WHERE `id`=1');
    if ($mode === 'wide') \db_exec('UPDATE `kolhoz_storage` SET `count`=? WHERE `id`=1', [str_repeat('9',65)]);
    if ($mode === 'huge') \db_query('UPDATE `kolhoz_quarry` SET `count`=9007199254740992 WHERE `id`=7');
    if (str_contains($mode,'fail')) \db_query('ALTER TABLE `kolhoz_storage` ADD CONSTRAINT `mine_storage_limit` CHECK (`count` <= 150)');
    $all=str_starts_with($mode,'all'); $action=$all?'magnet_all':'magnet'; $_GET=['mymine'=>1,$action=>1]; $_SESSION=[]; $gos=['id_plant2'=>0,'type'=>'']; $mc=null;
    if (str_contains($mode,'gos')) {
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_user` (`id` INT PRIMARY KEY, `id_user` INT, `id_collective` INT) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_rating_gos` (`id_user` INT, `id_collective` INT, `count` INT, `time` INT) ENGINE=InnoDB');
        \db_query('INSERT INTO `kolhoz_collective` VALUES (7)');
        if (!str_contains($mode,'missing_member')) \db_query('INSERT INTO `kolhoz_collective_user` VALUES (1,3,7)');
        $gos=['id_plant2'=>7,'type'=>'']; $mc=['id'=>7];
        if (str_contains($mode,'absent')) $gos=[];
        if (str_contains($mode,'mismatch')) $gos=['id_plant2'=>8,'type'=>'harvest2'];
        if (str_contains($mode,'double')) $gos=['id_plant2'=>7,'type'=>'harvest2'];
        if (str_contains($mode,'no_type')) $gos=['id_plant2'=>7];
        set_error_handler(static function ($severity, $message, $file, $line) { throw new \ErrorException($message, 0, $severity, $file, $line); });
    }
    $source=file_get_contents(__DIR__.'/../../../inc/mine/'.$action.'.php');
    ob_start(); register_shutdown_function(function () use ($mode) { ob_end_clean(); $result=[\db_val('SELECT `count` FROM `kolhoz_storage` WHERE `id_user`=3 LIMIT 1'),\db_val('SELECT `cvest5` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `sadovod` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `cook_mas` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `energi` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_mine` WHERE `id_plant2`=0')]; if (str_contains($mode,'gos')) $result[]=\db_val('SELECT COALESCE(SUM(`count`),0) FROM `kolhoz_collective_rating_gos`'); echo json_encode($result); });
    try { eval('namespace MineHarvestHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
