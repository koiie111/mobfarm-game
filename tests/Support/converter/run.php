<?php
namespace ConverterHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100), `rubies` VARCHAR(100), `dostig` INT, `cook_mas` INT, `time_obmen` BIGINT) ENGINE=InnoDB');
    $time=2000000000;
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, ?, ?, 0, 0, ?)', ['10000', '200', $time-14400]);
    if (($argv[2] ?? '') === 'full') \db_exec('UPDATE `kolhoz_user` SET `time_obmen` = ? WHERE `id` = 3', [$time-200000]);
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[2] ?? '') === 'wide') \db_exec('UPDATE `kolhoz_user` SET `money`=?, `rubies`=?', ['1'.str_repeat('0',39).'.5','1'.str_repeat('0',39).'.25']);
    if (($argv[2] ?? '') === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `money`=?, `rubies`=?', [str_repeat('9',59).'.5',str_repeat('9',59).'.5']);
    if (($argv[2] ?? '') === 'balance') \db_exec('UPDATE `kolhoz_user` SET `money` = 1, `rubies` = 0 WHERE `id` = 3');
    if (($argv[2] ?? '') === 'quota') \db_exec('UPDATE `kolhoz_user` SET `time_obmen` = ? WHERE `id` = 3', [$time]);
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $_GET[$argv[1]]=1;
    $_GET['once']=\action_token_issue(3,'converter');
    $source = file_get_contents(__DIR__ . '/../../../inc/converter.php');
    $source = str_replace("require_once __DIR__ . '/lib/action_token.php';", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `money`, `rubies`, `time_obmen` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    try { eval('namespace ConverterHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
