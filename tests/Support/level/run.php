<?php
namespace LevelHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function db_querll($sql, array $params = []) { return \db_query($sql, $params); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(20), `level` INT, `rating` VARCHAR(50), `money` VARCHAR(100), `rubies` VARCHAR(100), `refi` INT, `id_prig` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_level` (`level` INT, `rating` INT, `rubies` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mail` (`id_user` INT, `id_kont` INT, `msg` TEXT, `time` INT, `type` VARCHAR(10)) ENGINE=InnoDB');
    foreach (['kolhoz_plant', 'kolhoz_fish', 'kolhoz_plant2', 'kolhoz_tree', 'kolhoz_pet'] as $table) \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT, `name` VARCHAR(30), `level` INT) ENGINE=InnoDB");
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, ?, 1, ?, ?, ?, 4, 0), (4, ?, 1, 0, ?, ?, 0, 0)', ['synthetic_player', '200', '1000', '100', 'synthetic_ref', '1000', '100']);
    \db_query('INSERT INTO `kolhoz_level` VALUES (2, 100, 7), (3, 1000, 7)');
    if (($argv[1] ?? '') === 'missing_ref') \db_exec('DELETE FROM `kolhoz_user` WHERE `id`=4');
    if (($argv[1] ?? '') === 'missing_inviter') {
        \db_exec('UPDATE `kolhoz_user` SET `level`=43, `rating`=2000000, `refi`=0, `id_prig`=999999 WHERE `id`=3');
        \db_exec('INSERT INTO `kolhoz_level` VALUES (44, 100, 7), (45, 1000000000, 7)');
    }
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    $mode=$argv[1] ?? '';
    if (($argv[1] ?? '') === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `money`=? WHERE `id`=3', [str_repeat('9',59).'.5']);
    if (($argv[1] ?? '') === 'wide') \db_exec('UPDATE `kolhoz_user` SET `money`=?, `rubies`=?', ['1'.str_repeat('0',39).'.5','1'.str_repeat('0',39).'.25']);
    if (($argv[1] ?? '') === 'balance') \db_exec('UPDATE `kolhoz_user` SET `money` = 2000, `rubies` = 200');
    if (($argv[1] ?? '') === 'level') \db_exec('UPDATE `kolhoz_user` SET `level` = 2 WHERE `id` = 3');
    if (($argv[1] ?? '') === 'fail') \db_exec('ALTER TABLE `kolhoz_mail` DROP `type`');
    $source=file_get_contents(__DIR__ . '/../../../inc/tick/level.php');
    $source=str_replace('__DIR__', var_export(dirname(__DIR__, 3).'/inc/tick', true), $source);
    ob_start();
    register_shutdown_function(function () use (&$ku, $mode) {
        ob_end_clean();
        $player=\db_row('SELECT `level`, `money`, `rubies` FROM `kolhoz_user` WHERE `id` = 3');
        $player['ref']=\db_row('SELECT `money`, `rubies` FROM `kolhoz_user` WHERE `id` = 4');
        $player['mail']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mail`');
        if ($mode==='foreign' || $mode==='outer') { $player['snapshot']=$mode==='foreign' ? $GLOBALS['foreign_snapshot'] : $ku; $player['global']=$GLOBALS['ku']; }
        echo json_encode($player);
    });
    eval('declare(strict_types=1); namespace LevelHarness; ?>' . str_replace('declare(strict_types=1);','',$source));
    try { if ($mode==='foreign') { (static function () { $actor=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku']=['id'=>999,'money'=>'77','rubies'=>'88','level'=>9]; tick_level($actor); $GLOBALS['foreign_snapshot']=$actor; })(); } elseif ($mode==='outer') \db_tx(static function () use (&$ku) { tick_level($ku); return false; }); else tick_level($ku); } catch (\RuntimeException $e) {}
}
