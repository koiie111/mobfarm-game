<?php
namespace PondSeatHarness {
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100), `level` INT, `last_plant_f` INT, `seeder_f` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground_f` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_fish` (`id` INT PRIMARY KEY, `level` INT, `cena` INT, `rating` INT, `time_soil` INT, `time` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100','100',30,5,1)");
    \db_query("INSERT INTO `kolhoz_ground_f` VALUES (1,3,0,'0','1',0,0,0),(2,3,0,'0','1',0,0,0),(3,3,0,'0','0',0,0,0)");
    \db_query('INSERT INTO `kolhoz_fish` VALUES (5,1,10,2,600,6000)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $time=time(); $mode=$argv[1] ?? '';
    \db_query("UPDATE `kolhoz_user` SET `money`='200',`rating`='1000' WHERE `id`=3");
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if (str_contains($mode,'fail')) \db_query('ALTER TABLE `kolhoz_ground_f` ADD CONSTRAINT `pond_seat_limit` CHECK (`id_plant`=0)');
    $all=str_starts_with($mode,'all'); $action=$all?'seat_all':'seat'; $_GET=['f_myfarm'=>1,$action=>1]; if (!$all) $_GET['select']=5;
    $_SESSION=[]; $mc=null; $mcu=null; $seeder_f_act_skid=0; $rat_lib_act=0;
    if (str_contains($mode,'negative')) { $seeder_f_act_skid=200; $seeder_d_act_skid=1; }
    {
        \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT, `scope` VARCHAR(128), `expires` INT) ENGINE=InnoDB');
        // Четыре места исключают автоматический стартовый добор в этом unit-сценарии.
        if ($all) \db_query("INSERT INTO `kolhoz_ground_f` VALUES (4,3,0,'0','0',0,0,0)");
        session_start(); require __DIR__.'/../../../inc/lib/action_token.php';
        $_GET['once']=\action_token_issue(3,$all?'pond_seat_all':'pond_seat_single');
        if ($all) {
            require_once __DIR__.'/../../../inc/lib/experience.php';
            $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_seat.php');
            $helper=str_replace('__DIR__',var_export(dirname(__DIR__,3).'/inc/lib',true),$helper);
            eval('declare(strict_types=1); namespace PondSeatHarness; ?>'.str_replace('declare(strict_types=1);','',$helper));
        }
    }
    require_once __DIR__.'/../../../inc/lib/beds.php';
    require_once __DIR__.'/../../../inc/lib/bed_seat.php';
    $bedSource=file_get_contents(__DIR__.'/../../../inc/lib/bed_seat.php');
    $bedSource=preg_replace('~^require_once __DIR__[^;]+;\s*~m', '', $bedSource);
    $bedSource=str_replace("include_once 'inc/foot.php';", '', $bedSource);
    eval('namespace PondSeatHarness; ?>'.str_replace('declare(strict_types=1);','',$bedSource));
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm/'.$action.'.php');
    if ($all) $source=str_replace(["require_once 'inc/lib/manual_seat.php';", "include_once 'inc/foot.php';"],'', $source);
    $source=preg_replace('~^require_once .*;\s*~m', '', $source);
    ob_start(); register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_plant`=5')]); });
    try { eval('namespace PondSeatHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
