<?php
namespace VegetableGameHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function action_token_issue($uid,$scope): string { return str_repeat('0',64); }
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function random_int($min, $max): int { return array_shift($GLOBALS['draws']); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `rubies` VARCHAR(100), `puly` DECIMAL(65,0)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, '30', 5)");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    $mode=$argv[1];
    if ($mode === 'buy' || $mode === 'buy_ok' || $mode === 'wide_buy') $_GET['puly']=1; else $_GET['go']=1;
    if ($mode === 'buy') \db_query("UPDATE `kolhoz_user` SET `rubies`='0' WHERE `id`=3");
    if (str_starts_with($mode, 'wide_')) \db_exec('UPDATE `kolhoz_user` SET `rubies`=? WHERE `id`=3', ['1'.str_repeat('0',39).'.5']);
    if (in_array($mode, ['wide_ammo','wide_buy'], true)) \db_exec('UPDATE `kolhoz_user` SET `puly`=? WHERE `id`=3', ['1'.str_repeat('0',39).'7']);
    if ($mode === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `rubies`=? WHERE `id`=3', [str_repeat('9',59).'.5']);
    if ($mode === 'win') \db_query("UPDATE `kolhoz_user` SET `rubies`='40' WHERE `id`=3");
    if ($mode === 'loss') \db_query("UPDATE `kolhoz_user` SET `rubies`='0' WHERE `id`=3");
    if ($mode === 'ammo') \db_query('UPDATE `kolhoz_user` SET `puly`=0 WHERE `id`=3');
    $GLOBALS['draws']=[in_array($mode, ['win', 'ammo', 'wide_win', 'overflow']) ? 5 : ($mode === 'find' ? 3 : (in_array($mode, ['jam','wide_ammo','wide_jam']) ? 4 : 2)), $mode === 'find' ? 1 : 5];
    $source=file_get_contents(__DIR__ . '/../../../inc/ruletka.php');
    $source=str_replace(["include_once 'inc/foot.php';","require_once 'inc/lib/action_token.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `rubies`, `puly` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    try { eval('namespace VegetableGameHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
