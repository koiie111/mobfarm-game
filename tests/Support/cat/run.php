<?php
namespace CatHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function random_int($min, $max): int { return array_shift($GLOBALS['draws']) ?? $min; }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function action_token_issue($uid,$scope): string { return str_repeat('0',64); }
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function update_mc($value): void { if (!empty($GLOBALS['fail_collective'])) throw new \RuntimeException('Ошибка колхоза'); }
    function time_left($value): string { return (string)$value; }
    function update_ku($field, $value): void { \db_exec("UPDATE `kolhoz_user` SET `$field` = ? WHERE `id` = 3", [$value]); }
    function minus_money($amount) { return \wallet_adjust(3, 'money', $amount, -1); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require_once __DIR__.'/../../../inc/lib/experience.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `money` VARCHAR(100), `rubies` VARCHAR(100), `rating` VARCHAR(100), `time_shmel` INT, `time_yastreb` INT, `time_drakon` INT, `scarecrow_time` INT, `vetriak_time` INT, `hydropinics_time` INT, `hydropinics_type` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 1, '500', '100', '0', 0, 0, 0, 0, 0, 0, 0)");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[1] ?? '') === 'balance') \db_query("UPDATE `kolhoz_user` SET `money`='1' WHERE `id` = 3");
    if (($argv[1] ?? '') === 'rewards') \db_query("UPDATE `kolhoz_user` SET `money`='1000', `rubies`='200', `rating`='100' WHERE `id` = 3");
    if (($argv[1] ?? '') === 'timer') \db_query('UPDATE `kolhoz_user` SET `time_shmel` = 2000000100 WHERE `id` = 3');
    $GLOBALS['draws']=[10,10,($argv[1] ?? '') === 'timer' ? 10 : 0,0,0,0,0,0,1,1];
    $GLOBALS['fail_collective']=($argv[1] ?? '') === 'fail';
    $_GET['start']=1; $_SESSION=[]; $time=2000000000;
    $source=file_get_contents(__DIR__ . '/../../../inc/kot.php');
    $source=str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/experience.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `money`, `rubies`, `rating`, `time_shmel` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    try { eval('namespace CatHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
