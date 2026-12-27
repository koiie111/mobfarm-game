<?php
namespace ArenaVictoryHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function random_int($min, $max): int { return $max; }
    function plus_rating($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'rating', $amount); }
    function plus_money($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'money', $amount); }
    function update_mc($rating): void { if (!empty($GLOBALS['fail_update_mc'])) throw new \RuntimeException('Ошибка записи'); }
    function db_exec($sql, array $params = []) { if (!empty($GLOBALS['fail_cleanup']) && str_starts_with($sql, 'DELETE FROM `tmp_arena`')) return -1; return \db_exec($sql,$params); }
    function db_query($sql, array $params = []) {
        $result = \db_query($sql, $params);
        if (!empty($GLOBALS['race']) && str_starts_with($sql, 'SELECT * FROM `arena` WHERE `lider`')) {
            $GLOBALS['fail_cleanup'] = ($argv[1] ?? '') === 'fail_cleanup';
    $GLOBALS['race'] = false;
            \db_exec('DELETE FROM `arena` WHERE `id` = 1');
        }
        return $result;
    }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(50), `rating` VARCHAR(50), `money` VARCHAR(50), `arena1` INT, `arena2` INT, `arena3` INT, `arena4` INT, `arena5` INT, `arena_win` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `arena` (`id` INT PRIMARY KEY, `lider` VARCHAR(50), `oponent` VARCHAR(50), `timer` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `tmp_arena` (`usr` VARCHAR(50), `oponent` VARCHAR(50), `step` VARCHAR(10), `protect` VARCHAR(20)) ENGINE=InnoDB');
    \db_exec('INSERT INTO `kolhoz_user` VALUES (3, ?, ?, ?, 50, 50, 1, 2, 3, 2), (4, ?, ?, ?, 1, 1, 1, 1, 1, 0)', ['synthetic_winner', '100', '100', 'synthetic_opponent', '0', '0']);
    \db_exec('INSERT INTO `arena` VALUES (1, ?, ?, ?)', ['synthetic_winner', 'synthetic_opponent', time()+1000]);
    \db_exec('INSERT INTO `tmp_arena` VALUES (?, ?, ?, ?), (?, ?, ?, ?)', ['synthetic_winner', 'synthetic_opponent', 'not', 'body', 'synthetic_opponent', 'synthetic_winner', 'not', 'body']);
    $GLOBALS['ku'] = \db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    $GLOBALS['fail_cleanup'] = ($argv[1] ?? '') === 'fail_cleanup';
    $GLOBALS['race'] = ($argv[1] ?? '') === 'race';
    $GLOBALS['fail_update_mc'] = ($argv[1] ?? '') === 'fail';
    $_SERVER['REQUEST_METHOD']='POST';
    $_GET['udar'] = 1;
    $_POST = ['a_kuda' => 'golova', 'p_kuda' => 'body'];
    $_SESSION = [];
    require_once __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_query('CREATE TEMPORARY TABLE kolhoz_action_claim LIKE kolhoz_action_claim');
    \db_query('CREATE TEMPORARY TABLE msg_arena LIKE msg_arena');
    $_POST['once'] = \action_token_issue(3, 'arena_turn:1:0');
    $source = file_get_contents(__DIR__ . '/../../../inc/arena/go_boy.php');
    $source = str_replace(["include_once 'inc/foot.php';", "include 'inc/foot.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row = \db_row('SELECT `rating`, `money`, `arena_win` FROM `kolhoz_user` WHERE `id` = 3');
        $row['battles'] = (int)\db_val('SELECT COUNT(*) FROM `arena`');
        echo json_encode($row);
    });
    try { eval('namespace ArenaVictoryHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
