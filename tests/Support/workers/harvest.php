<?php
namespace WorkerHarvestHarness {
    function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $pond=str_starts_with($mode,'trofim'); $ground=$pond?'kolhoz_ground_f':'kolhoz_ground'; $time=time();
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rating` VARCHAR(100), `gardener` INT, `garden_time` INT, `trofim` INT, `trofim_time` INT, `vodoley` INT, `sadovod` INT, `last_plant_f` INT, `last_soil_f` INT, `last_plant` INT, `last_soil` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `arena` ENUM('0','1'), `fish` ENUM('0','1') DEFAULT '0', `shop` TINYINT NULL) ENGINE=InnoDB");
    $plant=$pond?'kolhoz_fish':'kolhoz_plant'; \db_query("CREATE TEMPORARY TABLE `$plant` (`id` INT PRIMARY KEY, `count` INT, `time_soil` INT) ENGINE=InnoDB"); \db_query("INSERT INTO `$plant` VALUES (5,10,300)"); \db_exec("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`fish`,`shop`) VALUES (3,5,5,'0',?,1)",[$pond?'1':'0']);
    \db_query('CREATE TEMPORARY TABLE `last_plant_f` (`id` INT) ENGINE=InnoDB');
    \db_exec("INSERT INTO `kolhoz_user` VALUES (3,'1000',2,?,1,?,20,20,0,0,0,0)",[$time+5000,$time+5000]);
    \db_exec("INSERT INTO `$ground` VALUES (1,3,5,'1','1',?,0,0),(2,3,5,'1','1',?,0,0)",[0,0]);
    if (str_contains($mode,'unknown')) \db_query('UPDATE `kolhoz_warehouse` SET `shop` = NULL');
    if (str_contains($mode,'fail_stock')) \db_query('ALTER TABLE `kolhoz_warehouse` ADD CONSTRAINT `stock_limit` CHECK (`count` <= 5)');
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$ground` ADD CONSTRAINT `water_limit` CHECK (`id_plant`=5)");
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $gos=['id_plant'=>0,'type'=>'']; $mc=null; $mcu=null; $rat_school_act=2; $cultivator_act=0; $rat_cultivator_act=0; $_SESSION=[];
    if (str_contains($mode,'gos')) {
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_user` (`id` INT PRIMARY KEY, `id_user` INT, `id_collective` INT) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_rating_gos` (`id_user` INT, `id_collective` INT, `count` INT, `time` INT) ENGINE=InnoDB');
        \db_query('INSERT INTO `kolhoz_collective` VALUES (7)');
        if (!str_contains($mode,'missing_member')) \db_query('INSERT INTO `kolhoz_collective_user` VALUES (1,3,7)');
        $mc=['id'=>7]; $mcu=['id'=>1,'id_user'=>3,'id_collective'=>7]; $gos=['id_plant'=>5,'type'=>'harvest'];
    }
    if (str_contains($mode,'bonus')) $catchfish_act=100;
    if ($pond) {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/trofim.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerHarvestHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_trofim($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
        if (str_contains($mode,'repeat')) { try { tick_trofim($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {} }
    } else {
        require_once __DIR__.'/../../../inc/lib/worker_field.php';
        require_once __DIR__.'/../../../inc/lib/worker_experience.php';
        $source=file_get_contents(__DIR__.'/../../../inc/tick/gardener.php');
        $source=str_replace(["declare(strict_types=1);", "require_once __DIR__ . '/../lib/worker_field.php';", "require_once __DIR__ . '/../lib/worker_experience.php';"], '', $source);
        eval('declare(strict_types=1); namespace WorkerHarvestHarness; ?>'.$source);
        $effects=get_defined_vars(); $gos=$gos ?? [];
        try { tick_gardener($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {}
        if (str_contains($mode,'repeat')) { try { tick_gardener($ku,$time,$effects,$gos,$mc,$mcu); } catch (\Throwable $e) {} }
    }
    $result=[\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT COUNT(*) FROM `$ground` WHERE `id_plant` = 0"),\db_val('SELECT `sadovod` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id`=1'),\db_val('SELECT `shop` FROM `kolhoz_warehouse` WHERE `id`=1')]; if (str_contains($mode,'gos')) $result[]=\db_val('SELECT COALESCE(SUM(`count`),0) FROM `kolhoz_collective_rating_gos`'); echo json_encode($result);
}
