<?php
namespace BulkCellarSeatHarness {
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function db_querll($s,array $p=[]) { return \db_query($s,$p); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $mode=$argv[1]; $cellar=true; $time=time();
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground'; $suffix=$cellar?'2':''; $currency=$cellar?'rubies':'money';
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT, `scope` VARCHAR(128), `expires` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rubies` VARCHAR(100), `rating` VARCHAR(100), `level` INT, `last_plant` INT, `last_plant2` INT, `seeder2` INT, `day_rating` INT, `opyt1` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant$suffix` INT, `soil$suffix` ENUM('0','1'), `cultivator$suffix` ENUM('0','1'), `time` INT, `time_water$suffix` INT, `time_soil$suffix` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `kolhoz_plant$suffix` (`id` INT PRIMARY KEY, `cena` INT, `rating` INT, `time` INT, `time_soil$suffix` INT, `level` INT) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_lab_o` (`id_user` INT, `1` INT) ENGINE=InnoDB'); \db_query('CREATE TEMPORARY TABLE `kolhoz_lab_t` (`id_user` INT, `1` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'200','200','1000',10,0,5,1,20,0)");
    \db_query("INSERT INTO `$table` VALUES (1,3,0,'0','1',0,0,0),(2,3,0,'0','0',0,0,0),(3,3,0,'0','0',0,0,0),(4,3,0,'0','0',0,0,0)");
    \db_query("INSERT INTO `kolhoz_plant$suffix` VALUES (5,10,2,10000,600,1)"); \db_query('INSERT INTO `kolhoz_lab_o` VALUES (3,0)'); \db_query('INSERT INTO `kolhoz_lab_t` VALUES (3,0)');
    if (str_contains($mode,'low')) \db_query("UPDATE `kolhoz_user` SET `$currency`='1' WHERE `id`=3");
    if (str_contains($mode,'fail_ground')) \db_query("ALTER TABLE `$table` ADD CONSTRAINT `seat_limit` CHECK (`id_plant$suffix`=0)");
    if (str_contains($mode,'fail_day')) \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `day_limit` CHECK (`day_rating`<=20)');
    if (str_contains($mode,'fail_rating')) \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rating_limit` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mc=null; $mcu=null; $gos=['id_plant'=>0,'id_plant2'=>0,'type'=>'']; $_SESSION=[]; $rat_opyt1_act=0; $seeder2_act_skid=0; $rat_lib_act=0;
    $name='seat_all2'; session_start(); require __DIR__.'/../../../inc/lib/action_token.php'; $_GET=[$cellar?'mycellar':'myfarm'=>1,$name=>1,'select'=>5,'once'=>\action_token_issue(3,'cellar_seat_all')];
    $source=file_get_contents(__DIR__.'/../../../inc/'.$name.'.php');
    require_once __DIR__.'/../../../inc/lib/cellar_initialization.php';
    require_once __DIR__.'/../../../inc/lib/sale_decimal.php';
    require_once dirname(__DIR__).'/bed_source.php';
    $source=test_bed_source($source, 'seat');
    if (is_file(__DIR__.'/../../../inc/lib/manual_seat.php')) { require_once __DIR__.'/../../../inc/lib/experience.php'; $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_seat.php'); $helper=str_replace('__DIR__',var_export(dirname(__DIR__,3).'/inc/lib',true),$helper); eval('declare(strict_types=1); namespace BulkCellarSeatHarness; ?>'.str_replace('declare(strict_types=1);', '', $helper)); $source=str_replace("require_once 'inc/lib/manual_seat.php';",'', $source); }
    ob_start(); register_shutdown_function(function () use ($table,$suffix,$currency) { ob_end_clean(); echo json_encode([\db_val("SELECT `$currency` FROM `kolhoz_user` WHERE `id`=3"),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT `id_plant$suffix` FROM `$table` WHERE `id`=1"),\db_val('SELECT `day_rating` FROM `kolhoz_user` WHERE `id`=3')]); });
    try { eval('namespace BulkCellarSeatHarness; ?>'.$source); } catch (\Throwable $e) {}
}
