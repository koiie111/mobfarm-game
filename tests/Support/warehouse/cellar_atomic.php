<?php
namespace ManualCellarHarness {
    function cellar_fill_initial_locked($uid): void {}
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {}
    function passgen() { return 'test'; }
    function random_int($a,$b) { return str_contains($GLOBALS['mode'],'diamond') ? 1 : 2; }
    function db_querll($sql, array $params=[]) { return \db_query($sql,$params); }
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_polka2` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `time` INT, `soil2` ENUM('0','1'), `cultivator2` ENUM('0','1')) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant2` (`id` INT PRIMARY KEY, `count` INT, `time_soil2` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `sadovod` INT, `almaz` VARCHAR(100), `harvester2` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_market` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant2` INT, `count` INT, `arena` ENUM('0','1')) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_polka2` VALUES (1,3,5,0,'0','0')");
    \db_query('INSERT INTO `kolhoz_user` VALUES (3,0,0,1)'); \db_query('INSERT INTO `kolhoz_plant2` VALUES (5,10,300)');
    $mode=$argv[1] ?? '';
    if (true) {
        $count=5;
        $shop=$mode === 'purchased' ? 1 : ($mode === 'own' ? 0 : null);
        \db_exec("INSERT INTO `kolhoz_market` SET `id_user`=3, `id_plant2`=5, `count`=?, `arena`='0'",[$count]);
    }
    if (str_contains($mode,'fail_diamond')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `diamond_limit` CHECK (`almaz`='0')");
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `kolhoz_polka2` ADD CONSTRAINT `harvest_limit` CHECK (`id_plant2`=5)");
    if (str_contains($mode,'fail_stock')) \db_query('ALTER TABLE `kolhoz_market` ADD CONSTRAINT `stock_limit` CHECK (`count` <= 5)');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_rating_gos` (`id_user` INT, `id_collective` INT, `count` INT, `time` INT) ENGINE=InnoDB');
    if (str_contains($mode,'gos')) {
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY) ENGINE=InnoDB');
        \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_user` (`id` INT PRIMARY KEY, `id_user` INT, `id_collective` INT) ENGINE=InnoDB');
        \db_query('INSERT INTO `kolhoz_collective` VALUES (7)');
        if (!str_contains($mode,'missing_member')) \db_query('INSERT INTO `kolhoz_collective_user` VALUES (1,3,7)');
        $mc=['id'=>7];
    }
    $ku=['id'=>3,'sadovod'=>0,'harvester2'=>1]; $GLOBALS['ku'] =& $ku; $time=time(); $gos=str_contains($mode,'gos')?['id_plant2'=>5,'type'=>'harvest2']:['id_plant2'=>0,'type'=>'']; $_GET=['mycellar'=>1,(str_starts_with($mode,'all')?'harvest_all2':'harvest2')=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/'.(str_starts_with($mode,'all')?'harvest_all2.php':'harvest2.php'));
require_once dirname(__DIR__).'/bed_source.php';
require_once __DIR__.'/../../../inc/lib/manual_harvest.php';
$source=test_bed_source($source, 'harvest');
    ob_start();
    register_shutdown_function(function () { ob_end_clean(); echo json_encode([\db_val('SELECT `count` FROM `kolhoz_market` WHERE `id_user`=3'),\db_val('SELECT `sadovod` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `id_plant2` FROM `kolhoz_polka2` WHERE `id`=1'),\db_val('SELECT `almaz` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COALESCE(SUM(`count`),0) FROM `kolhoz_collective_rating_gos`')]); });
    try { eval('namespace ManualCellarHarness; ?>'.$source); } catch (\Throwable $e) {}
}
