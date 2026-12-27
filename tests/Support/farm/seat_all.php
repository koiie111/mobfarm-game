<?php
namespace FarmSeatHarness {
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {} function random_int($a,$b) { return 1; }
    function db_querll($s,array $p=[]) {
        $result=\db_query($s,$p);
        if (str_contains($s,'SELECT * FROM `kolhoz_plant`')) {
            $mode=$GLOBALS['farm_mode'] ?? '';
            if (in_array($mode,['price','price_low'],true)) \db_query('UPDATE `kolhoz_plant` SET `cena`=25');
            if ($mode==='level') \db_query('UPDATE `kolhoz_user` SET `level`=0');
            if ($mode==='seeder') \db_query('UPDATE `kolhoz_user` SET `seeder`=0');
            if ($mode==='catalog') \db_query('UPDATE `kolhoz_plant` SET `rating`=50');
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT, `scope` VARCHAR(128), `expires` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rating` VARCHAR(100), `zont` DECIMAL(65,0), `level` INT, `last_plant` INT, `seeder` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `soil` ENUM('0','1'), `cultivator` ENUM('0','1'), `time` INT, `time_water` INT, `time_soil` INT) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant` (`id` INT PRIMARY KEY, `level` INT, `cena` DECIMAL(65,0), `rating` INT, `time_soil` INT, `time` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100','100',1,30,5,1)");
    \db_query("INSERT INTO `kolhoz_ground` VALUES (1,3,0,'0','1',0,0,0),(2,3,0,'0','1',0,0,0),(3,3,0,'0','0',0,0,0),(4,3,7,'0','1',0,0,0),(5,4,0,'0','1',0,0,0)");
    \db_query('INSERT INTO `kolhoz_plant` VALUES (5,1,10,2,600,6000)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $time=time(); $mode=$argv[1] ?? ''; $GLOBALS['farm_mode']=$mode;
    \db_query("UPDATE `kolhoz_user` SET `money`='200',`rating`='1000',`zont`=5 WHERE `id`=3");
    if ($mode==='price_low') \db_query("UPDATE `kolhoz_user` SET `money`='30' WHERE `id`=3");
    if ($mode==='fraction') \db_query("UPDATE `kolhoz_user` SET `money`='19.125' WHERE `id`=3");
    if ($mode==='overflow') \db_query("UPDATE `kolhoz_plant` SET `cena`='100000000000000000000000000000000000000000000000000000000000'");
    if ($mode==='large') { \db_query("UPDATE `kolhoz_plant` SET `cena`='9223372036854775808'"); \db_query("UPDATE `kolhoz_user` SET `money`='20000000000000000000'"); }
    if ($mode==='low') \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id`=3");
    if ($mode==='fail') \db_query('ALTER TABLE `kolhoz_ground` ADD CONSTRAINT `farm_seat_limit` CHECK (`id` NOT IN (1,2) OR `id_plant`=0)');
    if ($mode==='missing_zont') \db_query('ALTER TABLE `kolhoz_user` DROP `zont`');
    session_start(); require __DIR__.'/../../../inc/lib/action_token.php';
    $_GET=['myfarm'=>1,'seat_all'=>1,'once'=>\action_token_issue(3,'farm_seat_all')]; $mc=null; $mcu=null; $gos=['id_plant'=>0,'type'=>'']; $seeder_act_skid=$mode==='discount' ? 5 : 0; $rat_lib_act=0;
    require_once __DIR__.'/../../../inc/lib/beds.php';
    require_once __DIR__.'/../../../inc/lib/bed_seat.php';
    $bedSource=file_get_contents(__DIR__.'/../../../inc/lib/bed_seat.php');
    $bedSource=preg_replace('~^require_once __DIR__[^;]+;\s*~m', '', $bedSource);
    $bedSource=str_replace("include_once 'inc/foot.php';", '', $bedSource);
    eval('namespace FarmSeatHarness; ?>'.str_replace('declare(strict_types=1);','',$bedSource));
    $source=file_get_contents(__DIR__.'/../../../inc/seat_all.php');
    $source=preg_replace('~^require_once .*;\s*~m', '', $source);
    ob_start(); register_shutdown_function(function () use ($mode) { ob_end_clean(); if ((string)\db_val('SELECT GROUP_CONCAT(`id_plant` ORDER BY `id`) FROM `kolhoz_ground` WHERE `id` IN (3,4,5)')!=='0,7,0') exit(2); $state=[\db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),$mode==='missing_zont' ? null : \db_val('SELECT `zont` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_plant`=5')]; if (in_array($mode,['fraction','price_low'],true)) $state[]=$_SESSION['no_money'] ?? null; echo json_encode($state); });
    try { eval('namespace FarmSeatHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
