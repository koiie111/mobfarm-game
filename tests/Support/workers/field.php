<?php
namespace WorkerFieldHarness {
    function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100), `gardener` INT, `garden_time` INT, `trofim` INT, `trofim_time` INT, `last_plant` INT, `last_soil` INT, `last_plant_f` INT, `last_soil_f` INT, `agronom` INT, `vodoley` INT, `sadovod` INT) ENGINE=InnoDB');
    $mode=$argv[1] ?? ''; $pond=str_starts_with($mode,'trofim'); $soilMode=str_contains($mode,'soil');
    $ground=$pond?'kolhoz_ground_f':'kolhoz_ground'; $crop=$pond?'kolhoz_fish':'kolhoz_plant'; $feed=$pond?'kolhoz_korm':'kolhoz_soil';
    \db_query("CREATE TEMPORARY TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$crop` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time_soil` INT, `time` INT, `count` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$feed` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time` INT) ENGINE=InnoDB");
    $time=time(); $role=$soilMode?3:2;
    \db_exec("INSERT INTO `kolhoz_user` VALUES (3,'100','100',?,?,1,?,5,1,5,1,10,0,0)",[$role,$time+5000,$time+5000]);
    if ($soilMode) \db_exec("INSERT INTO `$ground` VALUES (1,3,5,'0','1',?,0,0),(2,3,5,'0','1',?,0,0)",[$time+10000,$time+10000]);
    else \db_query("INSERT INTO `$ground` VALUES (1,3,0,'0','1',0,0,0),(2,3,0,'0','1',0,0,0)");
    \db_query("INSERT INTO `$crop` VALUES (5,10,2,600,6000,10)"); \db_query("INSERT INTO `$feed` VALUES (1,10,2,600)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    \db_query("UPDATE `kolhoz_user` SET `money`='200',`rating`='1000',`agronom`=20 WHERE `id`=3");
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if (str_contains($mode,'fail')) \db_query("ALTER TABLE `$ground` ADD CONSTRAINT `worker_field_limit` CHECK (".($soilMode?"`soil`='0'":"`id_plant`=0").")");
    $seeder_act_skid=str_contains($mode,'negative')?200:0; $soiler_act=0; $cultivator_act=0; $rat_school_act=0; $rat_lib_act=0;
    $gos=['id_plant'=>0,'type'=>'']; $mc=null; $mcu=null; $_SESSION=[];
    if ($pond) {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/trofim.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerFieldHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_trofim($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
    } else {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/gardener.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerFieldHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_gardener($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
    }
    echo json_encode([\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$ground` WHERE ".($soilMode?"`soil`='1'":"`id_plant`=5")),\db_val('SELECT `agronom` FROM `kolhoz_user` WHERE `id`=3')]);
}
