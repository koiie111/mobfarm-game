<?php
namespace ManualCleanHarness {
    function cellar_fill_initial_locked($uid): void {}
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $cellar=str_starts_with($mode,'cellar'); $time=time(); $table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':'';
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100), `time_cp` INT, `count_cp` INT, `last_plant` INT, `last_soil` INT, `last_plant2` INT, `last_soil2` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant$suffix` INT, `cultivator$suffix` ENUM('0','1'), `time` INT) ENGINE=InnoDB");
    \db_exec("INSERT INTO `kolhoz_user` VALUES (3,'200',?,2,5,6,7,8)",[$time+10000]);
    \db_exec("INSERT INTO `$table` VALUES (1,3,5,'1',?)",[$time+10000]);
    if (str_contains($mode,'expired')) \db_exec('UPDATE `kolhoz_user` SET `time_cp`=? WHERE `id`=3',[$time-1]);
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `rubies`='1' WHERE `id`=3");
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$table` ADD CONSTRAINT `clean_limit` CHECK (`id_plant$suffix`=5)");
    if (str_contains($mode,'fail_user')) \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `counter_limit` CHECK (`count_cp`<=2)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $_SESSION=[]; $_GET=[$cellar?'clean_polks':'clean_grounds'=>1,'ok'=>1];
    $source=file_get_contents(__DIR__.'/../../../inc/'.($cellar?'clean_polks':'clean_grounds').'.php');
    require_once dirname(__DIR__).'/bed_source.php';
    $source=test_bed_source($source, 'clean');
    if (is_file(__DIR__.'/../../../inc/lib/manual_clean.php')) { $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_clean.php'); eval('declare(strict_types=1); namespace ManualCleanHarness; ?>'.str_replace('declare(strict_types=1);', '', $helper)); $source=str_replace("require_once 'inc/lib/manual_clean.php';",'', $source); }
    ob_start(); register_shutdown_function(function () use ($table,$suffix) { ob_end_clean(); echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `count_cp` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT `id_plant$suffix` FROM `$table` WHERE `id`=1"),\db_val("SELECT `last_plant$suffix` FROM `kolhoz_user` WHERE `id`=3")]); });
    try { eval('namespace ManualCleanHarness; ?>'.$source); } catch (\Throwable $e) {}
}
