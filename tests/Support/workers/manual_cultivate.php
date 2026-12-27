<?php
namespace ManualCultivateHarness {
    function cellar_fill_initial_locked($uid): void {} function pond_fill_initial_locked($uid): void {}
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require_once __DIR__.'/../../../inc/lib/beds.php';
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $cellar=str_starts_with($mode,'cellar'); $pond=str_starts_with($mode,'pond'); $all=str_contains($mode,'all'); $time=time();
    $table=$pond?'kolhoz_ground_f':($cellar?'kolhoz_polka2':'kolhoz_ground'); $suffix=$cellar?'2':'';
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rating` VARCHAR(100), `irregate` INT, `cultivator` INT, `cultivator2` INT, `cultivator_f` INT, `vodoley` INT, `cook_mas` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant$suffix` INT, `soil$suffix` ENUM('0','1'), `cultivator$suffix` ENUM('0','1'), `time` INT, `time_water$suffix` INT, `time_soil$suffix` INT) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'1000',1,1,1,1,20,30)");
    \db_exec("INSERT INTO `$table` VALUES (1,3,0,'0','0',?,0,0),(2,3,0,'0','0',?,0,0)",[0,0]);
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$table` ADD CONSTRAINT `water_limit` CHECK (`cultivator$suffix`='0')");
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=null; $mcu=null; $_SESSION=[];
    $name=$cellar?($all?'cultivator_all2':'cultivator2'):($all?'cultivator_all':'cultivator'); if ($pond) $name=$all?'cultivator_all':'cultivator'; $cultivator_act=0; $cultivator2_act=0; $rat_school_act=0; $_GET=[$pond?'f_myfarm':($cellar?'mycellar':'myfarm')=>1,$name=>1];
    if (str_contains($mode,'strict')) { unset($cultivator2_act, $rat_school_act); $school_act=1; set_error_handler(static function ($severity, $message, $file, $line) { throw new \ErrorException($message, 0, $severity, $file, $line); }); }
    if (str_contains($mode,'boost')) { $cultivator2_act=200; $rat_school_act=3; }
    require_once __DIR__.'/../../../inc/lib/experience.php';
    foreach (['manual_cultivate.php','bed_cultivator.php'] as $lib) {
        $helper=file_get_contents(__DIR__.'/../../../inc/lib/'.$lib);
        $helper=preg_replace('/^require_once .*;\n/m','',$helper);
        $helper=str_replace('declare(strict_types=1);','',$helper);
        eval('declare(strict_types=1); namespace ManualCultivateHarness; ?>'.$helper);
    }
    $source=file_get_contents(__DIR__.'/../../../inc/'.($pond?'f_myfarm/':'').$name.'.php');
    $source=preg_replace('/^require_once .*;\n/m','',$source);
    ob_start(); register_shutdown_function(function () use ($table,$suffix) { ob_end_clean(); echo json_encode([\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$table` WHERE `cultivator$suffix` = '1'"),\db_val('SELECT `vodoley` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `cook_mas` FROM `kolhoz_user` WHERE `id`=3')]); });
    try { eval('namespace ManualCultivateHarness; ?>'.$source); } catch (\Throwable $e) {}
}
