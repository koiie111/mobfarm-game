<?php
namespace ArenaStatsHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function clear_arena(): void {}
    function cpgs($value): int { return 1; }
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function vremja($value): string { return ''; }
    function time_left($value): string { return ''; }
    function passgen(): string { return ''; }
    function no_rubies($value): void {}
    function minus_money($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'money', $amount, -1); }
    function minus_rubies($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'rubies', $amount, -1); }
    require __DIR__ . '/../../../inc/db.php';
    require_once __DIR__ . '/../../../inc/functions.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(50), `level` INT, `money` VARCHAR(100), `rubies` VARCHAR(100), `arena1` INT, `arena2` INT, `arena2max` INT, `arena3` INT, `arena4` INT, `arena5` INT, `arena_win` INT, `hp_time` INT, `tachka` INT, `time_tachka` INT) ENGINE=InnoDB');
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, ?, 35, ?, ?, 0, 50, 100, 0, 0, 0, 0, ?, 5, ?)', ['synthetic_hunter', '10000', '10000', time() + 1000, time() + 1000]);
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    $price = ['hp1' => 7000, 'hp_all' => 3500][$argv[1]] ?? 1;
    $_GET['once'] = \action_token_issue(3, 'arena_stat:'.$argv[1].':'.$price);
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (isset($argv[2])) \db_exec('UPDATE `kolhoz_user` SET `money` = ?, `rubies` = ? WHERE `id` = 3', [(int)$argv[2], (int)$argv[2]]);
    if (isset($argv[3])) \db_exec('UPDATE `kolhoz_user` SET `arena1` = 9 WHERE `id` = 3');
    $time = time(); $gos = ['id_plant' => 5, 'time' => $time];
    $_GET[$argv[1]] = 1;
    $source = file_get_contents(__DIR__ . '/../../../inc/arena/index.php');
    $source = str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `money`, `rubies`, `arena1`, `arena2`, `arena2max`, `arena3`, `arena4`, `arena5` FROM `kolhoz_user` WHERE `id` = 3'));
    });
    eval('namespace ArenaStatsHarness; ?>' . $source);
}
