<?php
namespace PlanetHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_q(): string { return ''; }
    function err_game($value): void {}
    function time_left($value): string { return (string)$value; }
    function rating($value): string { return (string)$value; }
    function update_mc($value): void {}
    function db_querll($sql, array $params = []) {
        $result=\db_query($sql, $params);
        if (!empty($GLOBALS['race']) && str_starts_with($sql, 'SELECT * FROM `kolhoz_loc_')) {
            $GLOBALS['race']=false;
            \db_exec('UPDATE `'.$GLOBALS['planetTable'].'` SET `product` = 0 WHERE `id` = 1');
        }
        return $result;
    }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require_once __DIR__ . '/../../../inc/lib/experience.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    $planet=$argv[1]; $action=$argv[2]; $mode=$argv[3] ?? '';
    if ($mode === 'double') $dexp=1;
    if ($mode === 'boost') { $sc_act=1; $vtr_act=1; $school_act=1; $lib_act=1; $dexp=1; }
    $table=$planet === 'one' ? 'kolhoz_loc_money' : 'kolhoz_loc_rubies';
    $GLOBALS['planetTable']=$table;
    $type=$mode === 'decimal' ? 'DECIMAL(65,0)' : 'VARCHAR(70)';
    \db_query("CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `elysium_open` INT, `money` $type, `rubies` $type, `euro` BIGINT, `rating` VARCHAR(100)) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$table` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `product` INT DEFAULT 0, `acceleration` INT DEFAULT 0, `start_time` INT DEFAULT 0, `end_time` INT DEFAULT 0, `results` INT DEFAULT 0) ENGINE=InnoDB");
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, 1, ?, ?, 100, ?)', ['20000000000000000001', '20000000000000001', '100']);
    \db_exec("INSERT INTO `$table` (`id_user`) VALUES (3)");
    $time=2000000000;
    if ($action === 'extraction') \db_exec("UPDATE `$table` SET `product` = 1, `end_time` = ? WHERE `id` = 1", [$time-1]);
    if ($action === 'acceleration') \db_exec("UPDATE `$table` SET `product` = 1, `start_time` = ?, `end_time` = ? WHERE `id` = 1", [$time-1000, $time+1000]);
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3'); $ku =& $GLOBALS['ku'];
    if ($mode === 'balance') \db_exec('UPDATE `kolhoz_user` SET `money` = 1, `rubies` = 1, `euro` = 1 WHERE `id` = 3');
    if ($mode === 'overflow') \db_exec('UPDATE `kolhoz_user` SET `money` = ?, `rubies` = ? WHERE `id` = 3', [str_repeat('9', 65), str_repeat('9', 65)]);
    $GLOBALS['race']=$mode === 'race';
    $_GET[$action]=1; $_SESSION=[];
    $_GET['once']=\action_token_issue(3, 'elysium_'.$planet.':'.($action==='new_spaceship'?'new':$action));
    $source=file_get_contents(__DIR__ . '/../../../inc/elysium/location_'.$planet.'.php');
    $source=str_replace(["include_once('inc/foot.php');", "require_once 'inc/lib/experience.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () use ($table) {
        $html=ob_get_clean();
        $row=\db_row('SELECT `money`, `rubies`, `euro`, `rating` FROM `kolhoz_user` WHERE `id` = 3');
        $row['ship']=\db_row("SELECT `product`, `acceleration`, `results` FROM `$table` WHERE `id` = 1");
        $row['ships']=(int)\db_val("SELECT COUNT(*) FROM `$table`");
        $row['html']=$html;
        echo json_encode($row);
    });
    try { eval('namespace PlanetHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
