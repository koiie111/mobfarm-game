<?php
namespace QuestRewardHarness {
    function csrf_check() {} function csrf_q() { return ''; } function hsc($s) { return (string)$s; }
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php'; require __DIR__.'/../../../inc/lib/action_token.php'; require __DIR__.'/../../../inc/lib/quest_reward.php';
    session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `last_zadanie` INT, `rubies` VARCHAR(100), `level` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `zadaniy` (`id` INT PRIMARY KEY, `id_plant` INT, `level` INT, `count` DECIMAL(65,0), `priz` DECIMAL(65,0)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `kolhoz_warehouse` (`id` INT PRIMARY KEY, `id_user` INT, `id_plant` INT, `count` INT, `shop` TINYINT NULL, `arena` ENUM('0','1')) ENGINE=InnoDB");
    \db_query('CREATE TEMPORARY TABLE `kolhoz_plant` (`id` INT PRIMARY KEY, `name` VARCHAR(20)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,5,'10',10)"); \db_query('INSERT INTO `zadaniy` VALUES (1,5,10,2,3)');
    \db_query("INSERT INTO `kolhoz_warehouse` VALUES (1,3,5,5,0,'0'),(2,3,5,10,1,'0')"); \db_query("INSERT INTO `kolhoz_plant` VALUES (5,'test')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    $mode=$argv[1] ?? 'single'; \db_query("UPDATE `kolhoz_user` SET `rubies`='20' WHERE `id`=3");
    if (in_array($mode, ['duplicate_single','duplicate_all'], true)) \db_query('INSERT INTO `zadaniy` VALUES (2,5,10,3,7)');
    if ($mode === 'third') \db_query('UPDATE `zadaniy` SET `count`=3, `priz`=1 WHERE `id`=1');
    if ($mode === 'unknown') \db_query('UPDATE `kolhoz_warehouse` SET `shop`=NULL WHERE `id`=1');
    if ($mode === 'fail') \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `quest_limit` CHECK (CAST(`rubies` AS DECIMAL(65,6)) <= 20)');
    $_SESSION=[]; $_GET=[in_array($mode, ['all','repeat','third','duplicate_all'], true) ? 'gotovo_all' : 'gotovo'=>1, 'quest_plant'=>'5', 'once'=>\action_token_issue(3, 'quest_reward:5')];
    require_once __DIR__.'/../../../inc/lib/catalog_image.php';
    $source=file_get_contents(__DIR__.'/../../../inc/quest.php'); $source=substr($source,0,strpos($source,"if(isset(\$_GET['sort']) &&"));
    $source=str_replace(["require_once __DIR__ . '/lib/catalog_image.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/quest_reward.php';", 'if (http_response_code() === 409) exit;'], ['', '', '', 'if (http_response_code() === 409) return;'], $source);
    $source=str_replace('exit;', 'return;', $source);
    ob_start(); try { eval('namespace QuestRewardHarness; ?>'.$source); if ($mode === 'repeat') eval('namespace QuestRewardHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    echo json_encode([\db_val('SELECT `rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id`=1'),\db_val('SELECT `count` FROM `kolhoz_warehouse` WHERE `id`=2')]);
}
