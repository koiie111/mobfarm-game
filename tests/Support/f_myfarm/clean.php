<?php
namespace PondCleanHarness {
    function csrf_check() {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/action_token.php'; require __DIR__.'/../../../inc/lib/pond_initialization.php';
    session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `rubies` VARCHAR(100), `time_cp` INT, `count_cp` INT, `last_plant_f` INT, `last_soil_f` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground_f` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `cultivator` ENUM('0','1'), `time` INT) ENGINE=InnoDB");
    $time=time(); $mode=$argv[1] ?? '';
    \db_exec("INSERT INTO `kolhoz_user` VALUES (3,30,'100',?,2,5,5)",[$mode==='free'?$time-1:$time+100]);
    \db_query("INSERT INTO `kolhoz_ground_f` VALUES (1,3,1,'1',0)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    if ($mode==='low') \db_query("UPDATE `kolhoz_user` SET `rubies`='5' WHERE `id`=3");
    if ($mode==='fail') \db_query('ALTER TABLE `kolhoz_ground_f` ADD CONSTRAINT `pond_clean_limit` CHECK (`id_plant`=1)');
    $_SESSION=[]; $_GET=['clean_grounds'=>1,'ok'=>1,'once'=>\action_token_issue(3, 'pond_clean_2')];
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm/clean_grounds.php');
    require_once dirname(__DIR__).'/bed_source.php';
    require_once __DIR__.'/../../../inc/lib/manual_clean.php';
    $source=test_bed_source($source, 'clean');
    ob_start(); register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `count_cp` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `id_plant` FROM `kolhoz_ground_f` WHERE `id`=1')]); });
    try { eval('namespace PondCleanHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
