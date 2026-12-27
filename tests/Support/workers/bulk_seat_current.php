<?php
namespace BulkSeatCurrentHarness {
    function csrf_check() {} function passgen() { return 'test'; } function update_mc($n) {}
    function db_querll($sql, array $params=[]) {
        $result=\db_query($sql,$params);
        if (str_contains($sql,'SELECT * FROM `'.$GLOBALS['bulk_catalog'].'`')) {
            $mode=$GLOBALS['bulk_mode']; $catalog=$GLOBALS['bulk_catalog']; $seeder=$GLOBALS['bulk_seeder']; $last=$GLOBALS['bulk_last'];
            if (in_array($mode,['price','price_low'],true)) \db_query("UPDATE `$catalog` SET `cena`=25");
            if ($mode==='level') \db_query('UPDATE `kolhoz_user` SET `level`=0');
            if ($mode==='seeder') \db_query("UPDATE `kolhoz_user` SET `$seeder`=2");
            if ($mode==='last') \db_query("UPDATE `kolhoz_user` SET `$last`=6");
            if ($mode==='catalog') \db_query("UPDATE `$catalog` SET `rating`=50");
        }
        return $result;
    }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $cellar=$argv[1]==='cellar'; $mode=$argv[2]; $GLOBALS['bulk_mode']=$mode;
    $table=$cellar?'kolhoz_polka2':'kolhoz_ground_f'; $suffix=$cellar?'2':''; $currency=$cellar?'rubies':'money';
    $catalog=$cellar?'kolhoz_plant2':'kolhoz_fish'; $seeder=$cellar?'seeder2':'seeder_f'; $last=$cellar?'last_plant2':'last_plant_f';
    $GLOBALS['bulk_catalog']=$catalog; $GLOBALS['bulk_seeder']=$seeder; $GLOBALS['bulk_last']=$last;
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT, `scope` VARCHAR(128), `expires` INT) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rubies` VARCHAR(100), `rating` VARCHAR(100), `level` INT, `$last` INT, `$seeder` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant$suffix` INT, `soil$suffix` ENUM('0','1'), `cultivator$suffix` ENUM('0','1'), `time` INT, `time_water$suffix` INT, `time_soil$suffix` INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$catalog` (`id` INT PRIMARY KEY, `cena` DECIMAL(65,0), `rating` INT, `time` INT, `time_soil$suffix` INT, `level` INT) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'200','200','1000',30,5,1)");
    // Две готовые, неподготовленная, занятая и чужая; добор не требуется.
    \db_query("INSERT INTO `$table` VALUES (1,3,0,'0','1',0,0,0),(2,3,0,'0','1',0,0,0),(3,3,0,'0','0',0,0,0),(4,3,9,'0','1',99999,0,0),(5,4,0,'0','1',0,0,0)");
    \db_query("INSERT INTO `$catalog` VALUES (5,10,2,10000,600,1)");
    if ($mode==='price_low') \db_query("UPDATE `kolhoz_user` SET `$currency`='30'");
    if ($mode==='fraction') \db_query("UPDATE `kolhoz_user` SET `$currency`='19.125'");
    if ($mode==='large') {
        \db_query("UPDATE `$catalog` SET `cena`='9223372036854775808'");
        \db_query("UPDATE `kolhoz_user` SET `$currency`='20000000000000000000'");
    }
    if ($mode==='overflow') \db_query("UPDATE `$catalog` SET `cena`='".str_repeat('9',59)."'");
    if ($mode==='discount') \db_query("UPDATE `$catalog` SET `cena`=11");
    if ($mode==='fail_ground') \db_query("ALTER TABLE `$table` ADD CONSTRAINT `bulk_limit` CHECK (`id_plant$suffix`<>5)");
    if ($mode==='fail_rating') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `bulk_rating` CHECK (`rating`='1000')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $time=time();
    $_SESSION=[]; $mc=null; $mcu=null; $gos=['id_plant2'=>0,'type'=>'']; $seeder2_act_skid=$seeder_f_act_skid=$mode==='discount'?10:0; $rat_lib_act=0;
    session_start(); require __DIR__.'/../../../inc/lib/action_token.php';
    $_GET=[$cellar?'mycellar':'f_myfarm'=>1,$cellar?'seat_all2':'seat_all'=>1,'once'=>\action_token_issue(3,$cellar?'cellar_seat_all':'pond_seat_all')];
    require_once __DIR__.'/../../../inc/lib/beds.php';
    require_once __DIR__.'/../../../inc/lib/bed_seat.php';
    $bedSource=file_get_contents(__DIR__.'/../../../inc/lib/bed_seat.php');
    $bedSource=preg_replace('~^require_once __DIR__[^;]+;\s*~m', '', $bedSource);
    $bedSource=str_replace("include_once 'inc/foot.php';", '', $bedSource);
    eval('namespace BulkSeatCurrentHarness; ?>'.str_replace('declare(strict_types=1);','',$bedSource));
    $source=file_get_contents(__DIR__.'/../../../inc/'.($cellar?'seat_all2.php':'f_myfarm/seat_all.php'));
    require_once __DIR__.'/../../../inc/lib/experience.php'; $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_seat.php'); $helper=str_replace('__DIR__',var_export(dirname(__DIR__,3).'/inc/lib',true),$helper);
    eval('declare(strict_types=1); namespace BulkSeatCurrentHarness; ?>'.str_replace('declare(strict_types=1);','',$helper));
    $source=str_replace(["require_once 'inc/lib/manual_seat.php';", "include_once 'inc/foot.php';"],'',$source);
    $source=preg_replace('~^require_once .*;\s*~m', '', $source);
    ob_start(); register_shutdown_function(function () use ($table,$suffix,$currency) {
        ob_end_clean(); $short=$_SESSION[$currency==='rubies'?'no_rubies':'no_money'] ?? '0';
        if (is_string($short) && preg_match('/^([0-9]+)(?:\.([0-9]+))?$/D',$short,$m)) $short=$m[1].(isset($m[2]) && rtrim($m[2],'0')!==''?'.'.rtrim($m[2],'0'):'');
        echo json_encode([\db_val("SELECT `$currency` FROM `kolhoz_user` WHERE `id`=3"),\db_val('SELECT `rating` FROM `kolhoz_user` WHERE `id`=3'),\db_val("SELECT GROUP_CONCAT(`id_plant$suffix` ORDER BY `id`) FROM `$table`"),(string)$short]);
    });
    try { eval('namespace BulkSeatCurrentHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
