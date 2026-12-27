<?php
namespace ManualTreeFoodHarness {
    // Одноразовые ссылки проверяются отдельно в HTTP-тестах.
    function manual_food_request($uid, $scope, $token, $feed) { return $feed(); }
    function db_querll($s,array $p=[]) { return \db_query($s,$p); } function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) { $GLOBALS['ct_calls'][]=$n; }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `workman` INT, `workman_time` INT, `fooder` INT, `conveyor` INT, `udob` INT, `rating` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_treeground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `level` INT, `time` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_tree` (`id` INT PRIMARY KEY, `rating` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT PRIMARY KEY, `id_user` INT, `count` INT) ENGINE=InnoDB');
    $time=time(); \db_exec("INSERT INTO `kolhoz_user` VALUES (3,1,?,1,0,10,'100')",[$time+10000]);
    \db_exec('INSERT INTO `kolhoz_treeground` VALUES (1,3,5,1,?),(2,3,5,1,?)',[$time,$time]);
    \db_query('INSERT INTO `kolhoz_tree` VALUES (5,2)'); \db_query('INSERT INTO `kolhoz_warehouse` VALUES (1,3,3)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    \db_query("UPDATE `kolhoz_user` SET `udob`=20,`rating`='1000' WHERE `id`=3");
    $mode=$argv[1] ?? ''; $_GET=str_starts_with($mode,'all')?['ydob_all'=>1]:['mytreefarm'=>1,'food'=>1,'select'=>1];
    if (str_contains($mode,'zero')) \db_query('UPDATE `kolhoz_tree` SET `rating`=0');
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    if ($mode==='empty') \db_query('UPDATE `kolhoz_warehouse` SET `count`=0 WHERE `id`=1');
    if (str_contains($mode,'fail_stock')) \db_query('ALTER TABLE `kolhoz_warehouse` ADD CONSTRAINT `marfa_limit` CHECK (`count`>=3)');
    if (str_contains($mode,'vet')) { $vet_act=1; $vet_ps_r=50; $ydob_ps_r=100; }
    $GLOBALS['ct_calls']=[]; $_SESSION=[]; $mc=null; $mcu=null;
    if (is_file(__DIR__.'/../../../inc/lib/manual_tree_food.php')) { $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_tree_food.php'); eval('declare(strict_types=1); namespace ManualTreeFoodHarness; ?>'.str_replace(['declare(strict_types=1);', '__DIR__'], ['', var_export(realpath(__DIR__.'/../../../inc/lib'), true)], $helper)); }
    $source=file_get_contents(__DIR__.'/../../../inc/'.(str_starts_with($mode,'all')?'ydob_all.php':'ydob.php').'');
    $source=str_replace("require_once 'inc/lib/manual_tree_food.php';",'', $source);
    ob_start(); register_shutdown_function(function () use ($time) { ob_end_clean(); echo json_encode([\db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id`=1'),\db_val('SELECT `udob` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_treeground` WHERE `time` > '.(int)$time),$GLOBALS['ct_calls']]); }); try { eval('namespace ManualTreeFoodHarness; ?>'.$source); } catch (\Throwable $e) {}
}
