<?php
namespace MarfaHarness {
    function collective_rating_credit_context($n,$uid,&$collective,&$member,$time) { $GLOBALS['ct_calls'][]=$n; }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require_once __DIR__.'/../../../inc/lib/manual_pet_food.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `workman` INT, `workman_time` INT, `fooder` INT, `conveyor` INT, `kormer` INT, `rating` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_petground` (`id` INT PRIMARY KEY, `id_user` INT, `id_pet` INT, `level` INT, `time` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_pet` (`id` INT PRIMARY KEY, `rating` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT PRIMARY KEY, `id_user` INT, `count` INT) ENGINE=InnoDB');
    $time=time(); \db_exec("INSERT INTO `kolhoz_user` VALUES (3,1,?,1,0,10,'100')",[$time+10000]);
    \db_exec('INSERT INTO `kolhoz_petground` VALUES (1,3,5,1,?),(2,3,5,1,?)',[$time,$time]);
    \db_query('INSERT INTO `kolhoz_pet` VALUES (5,2)'); \db_query('INSERT INTO `kolhoz_warehouse` VALUES (1,3,3)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    \db_query("UPDATE `kolhoz_user` SET `kormer`=20,`rating`='1000' WHERE `id`=3");
    $mode=$argv[1] ?? '';
    if ($mode==='empty') \db_query('UPDATE `kolhoz_warehouse` SET `count`=0 WHERE `id`=1');
    if ($mode==='fail') \db_query('ALTER TABLE `kolhoz_warehouse` ADD CONSTRAINT `marfa_limit` CHECK (`count`>=3)');
    $GLOBALS['ct_calls']=[]; $_SESSION=[]; $mc=null; $mcu=null;
    $source=file_get_contents(__DIR__.'/../../../inc/tick/marfa.php');
    eval('declare(strict_types=1); namespace MarfaHarness; ?>'.str_replace(['declare(strict_types=1);', "require_once __DIR__ . '/../lib/manual_pet_food.php';"], '', $source));
    try { tick_marfa($ku,$time,[],$mc,$mcu,$GLOBALS['db']); if ($mode==='repeat') tick_marfa($ku,$time,[],$mc,$mcu,$GLOBALS['db']); } catch (\RuntimeException $e) {}
    echo json_encode([\db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id`=1'),\db_val('SELECT `kormer` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_petground` WHERE `time` > '.(int)$time),$GLOBALS['ct_calls']]);
}
