<?php
namespace GiftHarness {
    function csrf_check(): void {}
    function plus_money($amount) { \db_query('UPDATE `kolhoz_user` SET `money` = `money` + ? WHERE `id` = 3', [$amount]); return (string) ((int)$GLOBALS['ku']['money'] + $amount); }
    function plus_rubies($amount) { \db_query('UPDATE `kolhoz_user` SET `rubies` = `rubies` + ? WHERE `id` = 3', [$amount]); return (string) ((int)$GLOBALS['ku']['rubies'] + $amount); }
    require dirname(__DIR__) . '/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rubies` VARCHAR(100), `level` INT, `podarok` BIGINT, `pod` INT, `timepodarok` BIGINT, `hydropinics_time` BIGINT, `hydropinics_type` INT, `botanik` BIGINT) ENGINE=InnoDB');
    $time=1700000000;
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'10','20',2,0,1,1700001000,1700000100,50,100)");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    $mode=$argv[1] ?? '';
    if ($mode === 'day15') \db_query('UPDATE `kolhoz_user` SET `pod`=15 WHERE `id`=3');
    if ($mode === 'repeat') \db_query('UPDATE `kolhoz_user` SET `podarok`=? WHERE `id`=3',[$time+86400]);
    if ($mode === 'fail') \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `gift_test` CHECK (`podarok` < 1700000100)');
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    session_start();
    $_GET['once'] = \action_token_issue(3, 'daily_gift');
    $source=file_get_contents(__DIR__.'/../../../inc/podarok.php');
    ob_start(); try { eval('namespace GiftHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    echo json_encode(\db_row('SELECT `money`,`rubies`,`podarok`,`pod`,`hydropinics_time`,`hydropinics_type`,`botanik` FROM `kolhoz_user` WHERE `id`=3'));
}
