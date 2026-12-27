<?php
namespace WorkerCultivateHarness {
    function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $pond=str_starts_with($mode,'trofim'); $ground=$pond?'kolhoz_ground_f':'kolhoz_ground'; $time=time();
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rating` VARCHAR(100), `gardener` INT, `garden_time` INT, `trofim` INT, `trofim_time` INT, `vodoley` INT, `last_plant_f` INT, `last_soil_f` INT, `last_plant` INT, `last_soil` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id_user` INT, `arena` ENUM(\'0\',\'1\')) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `last_plant_f` (`id` INT) ENGINE=InnoDB');
    \db_exec("INSERT INTO `kolhoz_user` VALUES (3,'1000',2,?,1,?,20,0,0,0,0)",[$time+5000,$time+5000]);
    \db_exec("INSERT INTO `$ground` VALUES (1,3,0,'0','0',?,0,0),(2,3,0,'0','0',?,0,0)",[0,0]);
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$ground` ADD CONSTRAINT `water_limit` CHECK (`cultivator`='0')");
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=null; $mcu=null; $rat_school_act=2; $cultivator_act=0; $rat_cultivator_act=0; $_SESSION=[];
    if ($pond) {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/trofim.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerCultivateHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_trofim($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
        if (str_contains($mode,'repeat')) { try { tick_trofim($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {} }
    } else {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/gardener.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerCultivateHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_gardener($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
        if (str_contains($mode,'repeat')) { try { tick_gardener($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {} }
    }
    echo json_encode([\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$ground` WHERE `cultivator` = '1'"),\db_val('SELECT `vodoley` FROM `kolhoz_user` WHERE `id`=3')]);
}
