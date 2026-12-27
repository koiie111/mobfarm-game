<?php
namespace PondHarness {
    function action_token_consume_tx($uid,$scope,$token) { return true; } function csrf_check() {} function cpg($n) { return \cpg($n); } function db_querll($sql, array $params=[]) { if (($GLOBALS['pond_mode'] ?? '') === 'fail' && str_starts_with($sql, 'INSERT INTO `kolhoz_ground_f`')) return false; return \db_query($sql,$params); } function db_exec($sql, array $params=[]) { if (($GLOBALS['pond_mode'] ?? '') === 'fail' && str_starts_with($sql, 'INSERT INTO `kolhoz_ground_f`')) return -1; return \db_exec($sql,$params); }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_ground_f` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT DEFAULT 0, `soil` ENUM('0','1') DEFAULT '0', `cultivator` ENUM('0','1') DEFAULT '0', `time` INT DEFAULT 0) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'100')"); \db_query('INSERT INTO `kolhoz_ground_f` (`id_user`) VALUES (3),(3),(3),(3)');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $mode=$argv[1] ?? '';
    if ($mode === 'low') \db_query("UPDATE `kolhoz_user` SET `rubies`='5' WHERE `id`=3");
    $GLOBALS['pond_mode']=$mode;
    $_GET=['new_ground'=>1,'ok'=>1]; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/f_myfarm/new_ground.php');
    require_once dirname(__DIR__).'/bed_source.php';
    $helper=file_get_contents(__DIR__.'/../../../inc/lib/manual_ground_purchase.php');
    eval('namespace PondHarness; ?>'.str_replace('declare(strict_types=1);','',$helper));
    $source=test_bed_source($source, 'purchase');
    require_once __DIR__.'/../../../inc/lib/pond_initialization.php';
    ob_start(); try { eval('namespace PondHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user`=3')]);
}
