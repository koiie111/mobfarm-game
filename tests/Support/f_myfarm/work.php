<?php
namespace { function update_mc($n) {} }
namespace PondWorkHarness {
    // Экономический харнес: реальный claim и добор проверены WaterAuthorizationTest/WaterAcceptanceTest.
    function action_token_consume_tx($uid,$scope,$token) { return true; }
    function pond_fill_initial_locked($uid) {}
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {}
    function db_querll($sql,array $params=[]) { return \db_query($sql,$params); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rating` VARCHAR(100), `cultivator_f` INT, `irregate_f` INT, `level` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground_f` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100',1,1,30)");
    $mode=$argv[1] ?? 'cultivate'; $time=time(); $water=str_starts_with($mode,'water');
    if ($water) \db_exec("INSERT INTO `kolhoz_ground_f` VALUES (1,3,1,'1','1',?,0,0),(2,3,1,'1','1',?,0,0)",[$time+10000,$time+10000]);
    else \db_query("INSERT INTO `kolhoz_ground_f` VALUES (1,3,0,'0','0',0,0,0),(2,3,0,'0','0',0,0,0)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; \db_query("UPDATE `kolhoz_user` SET `rating`='1000' WHERE `id`=3");
    if (str_ends_with($mode,'fail')) \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `pond_rating_limit` CHECK (CAST(`rating` AS DECIMAL(65,6)) <= 1000)');
    $action=$water?'water':'cultivator'; if (str_contains($mode,'all')) $action.='_all';
    $_GET=['f_myfarm'=>1,$action=>1]; $_SESSION=[]; $mc=null; $mcu=null;
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm/'.$action.'.php');
    require_once dirname(__DIR__).'/bed_source.php';
    require_once __DIR__.'/../../../inc/lib/experience.php';
    require_once __DIR__.'/../../../inc/lib/manual_pond_water.php';
    require_once __DIR__.'/../../../inc/lib/manual_cultivate.php';
    $source=test_bed_source($source, $water ? 'water' : 'cultivator');
    ob_start(); register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'), \db_val("SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `cultivator`='1'"), \db_val('SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `time_water`>0')]); });
    try { eval('namespace PondWorkHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
