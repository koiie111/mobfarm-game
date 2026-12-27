<?php
namespace ArenaOriginHarness {
    function csrf_check() {} function csrf_q() { return ''; } function k_page($a,$b) { return 1; } function page($a) { return 1; }
    function hsc($s) { return $s; } function msg_game($s) {} function no_rubies($s) {}
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/action_token.php'; session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant` (`id` INT PRIMARY KEY, `money` INT, `count` INT, `level` INT, `name` VARCHAR(30)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `arena` ENUM('0','1'), `shop` TINYINT NULL) ENGINE=InnoDB");
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'1000')"); \db_query("INSERT INTO `kolhoz_plant` VALUES (5,1,1,1,'test')");
    if (($argv[1] ?? '') === 'mixed') \db_query("INSERT INTO `kolhoz_warehouse` (`id_user`,`id_plant`,`count`,`arena`,`shop`) VALUES (3,5,5,'0',0)");
    if (($argv[1] ?? '') === 'fail') \db_query('ALTER TABLE `kolhoz_warehouse` ADD CONSTRAINT `arena_origin_limit` CHECK (`count` < 300)');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku; $_GET=['select'=>5,'once'=>\action_token_issue(3,'arena_buy_plant')]; $set=['p_str'=>10];
    $source=file_get_contents(__DIR__.'/../../../inc/arena/buy_plant.php'); $source=str_replace(["include_once 'inc/foot.php';","require_once __DIR__ . '/../lib/action_token.php';"], '', $source);
    ob_start(); try { eval('namespace ArenaOriginHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    $stock=\db_row('SELECT `count`,`shop`,`arena` FROM `kolhoz_warehouse` WHERE `id_user`=3');
    if (($argv[1] ?? '') === 'fail') echo json_encode(['stock'=>$stock,'rubies'=>\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3')]); else echo json_encode($stock);
}
