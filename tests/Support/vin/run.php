<?php
namespace VinHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function action_token_issue($uid,$scope): string { return 'synthetic'; }
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function err_game($message): void {}
    function time_left($value): string { return (string)$value; }
    function rating($value): string { return (string)$value; }
    function update_mc($value): void {}
    function db_querll($sql, array $params = []) {
        $result=\db_query($sql, $params);
        if (!empty($GLOBALS['harvest_race']) && str_starts_with($sql, 'SELECT * FROM `kolhoz_vin` WHERE `id` = ?')) {
            $GLOBALS['harvest_race']=false;
            \db_exec('UPDATE `kolhoz_vin` SET `product` = 0 WHERE `id` = 1');
        }
        return $result;
    }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require_once __DIR__ . '/../../../inc/lib/experience.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `money` VARCHAR(100), `rubies` VARCHAR(100), `euro` BIGINT, `rating` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_vin` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `product` INT DEFAULT 0, `acceleration` INT DEFAULT 0, `start_time` INT DEFAULT 0, `end_time` INT DEFAULT 0, `results` INT DEFAULT 0) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 35, '1000', '30000', 10000, '100')");
    \db_query('INSERT INTO `kolhoz_vin` VALUES (1, 3, 0, 0, 0, 0, 0)');
    $time=2000000000;
    $action=$argv[1];
    if (($argv[2] ?? '') === 'double') $dexp=1;
    if (($argv[2] ?? '') === 'boost') { $sc_act=1; $vtr_act=1; $school_act=1; $lib_act=1; $dexp=1; }
    if ($action === 'extraction') \db_exec('UPDATE `kolhoz_vin` SET `product` = 1, `end_time` = ? WHERE `id` = 1', [$time-1]);
    if ($action === 'acceleration') \db_exec('UPDATE `kolhoz_vin` SET `product` = 1, `start_time` = ?, `end_time` = ? WHERE `id` = 1', [$time-1000, $time+1000]);
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[2] ?? '') === 'wide') \db_exec('UPDATE `kolhoz_user` SET `money`=?, `rating`=? WHERE `id`=3', ['1'.str_repeat('0',39).'.5','1'.str_repeat('0',39).'.25']);
    if (($argv[2] ?? '') === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `money`=? WHERE `id`=3', [str_repeat('9',59).'.5']);
    if (($argv[2] ?? '') === 'balance') \db_exec('UPDATE `kolhoz_user` SET `rubies` = 1, `euro` = 1 WHERE `id` = 3');
    $GLOBALS['harvest_race'] = ($argv[2] ?? '') === 'race';
    $_GET[$action]=1;
    $_SESSION=[];
    $source=file_get_contents(__DIR__ . '/../../../inc/vin.php');
    $source=str_replace(["include_once('inc/foot.php');", "require_once 'inc/lib/experience.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `money`, `rubies`, `euro`, `rating` FROM `kolhoz_user` WHERE `id` = 3');
        $row['vine']=\db_row('SELECT `product`, `acceleration`, `results` FROM `kolhoz_vin` WHERE `id` = 1');
        $row['vines']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_vin`');
        echo json_encode($row);
    });
    try { eval('namespace VinHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
