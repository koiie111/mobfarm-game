<?php
namespace GiftHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function csrf_check(): void {}
    function csrf_field(): string { return ''; }
    function antimat($value): string { return (string)$value; }
    function strlen2($value): int { return strlen($value); }
    function my_esc($value): string { return \db_escape($value); }
    function hsc($value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
    function db_querll($sql, array $params = []) { return \db_query($sql, $params); }
    require __DIR__ . '/../../../inc/config.php';
    $config=\app_config_defaults();
    if (str_starts_with($argv[1] ?? '', 'limit_')) $config['GIFT_MESSAGE_MAX_CHARS']=5;
    \app_config_current($config);
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    require __DIR__ . '/../../../inc/lib/catalog.php';
    session_start();
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(20), `money` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_gift_cat` (`id` INT PRIMARY KEY, `name` VARCHAR(30)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_gift` (`id` INT PRIMARY KEY, `id_cat` INT, `name` VARCHAR(30), `cena` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_blacklist` (`id_user` INT, `id_ank` INT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_gifts` (`id` INT PRIMARY KEY AUTO_INCREMENT, `id_user` INT, `id_kont` INT, `msg` TEXT, `time` INT, `id_gift` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 'sender', '1000'), (4, 'recipient', '0')");
    \db_query("INSERT INTO `kolhoz_gift_cat` VALUES (1, 'cat')");
    \db_query("INSERT INTO `kolhoz_gift` VALUES (1, 1, 'gift', 100)");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[1] ?? '') === 'balance') \db_query('UPDATE `kolhoz_user` SET `money` = 1 WHERE `id` = 3');
    if (($argv[1] ?? '') === 'fail') \db_query('ALTER TABLE `kolhoz_gifts` DROP `id_gift`');
    if (($argv[1] ?? '') === 'free') \db_query('UPDATE `kolhoz_gift` SET `cena` = 0 WHERE `id` = 1');
    if (($argv[1] ?? '') === 'negative') \db_query('UPDATE `kolhoz_gift` SET `cena` = -100 WHERE `id` = 1');
    $ank=\db_row('SELECT id, nick FROM `kolhoz_user` WHERE `id` = 4');
    $_GET=['presents' => 4, 'do' => 1, 'cat' => 1, 'gift' => 1, 'ok' => 1];
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT UNSIGNED, `scope` VARCHAR(128), `expires` INT UNSIGNED) ENGINE=InnoDB');
    $_POST=['msg' => str_repeat('x', match ($argv[1] ?? '') { 'limit_ok'=>5, 'limit_long'=>6, 'default_ok'=>512, 'default_long'=>513, default=>5 }), 'once'=>\action_token_issue(3,'gift:4:1')]; $time=123;
    $source=file_get_contents(__DIR__ . '/../../../inc/presents.php');
    $source=str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/catalog.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `money` FROM `kolhoz_user` WHERE `id` = 3');
        $row['gifts']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_gifts`');
        echo json_encode($row);
    });
    try { eval('namespace GiftHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
