<?php
namespace ForumCommentHarness {
    require __DIR__ . '/../test_db_guard.php';
    function csrf_check(): void {}
    function hsc($value): string { return (string)$value; }
    function antimat($value): string { return (string)$value; }
    function plus_rubies($value) { return \wallet_adjust(3, 'rubies', $value); }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    require __DIR__ . '/../../../inc/lib/action_token.php';
    session_start();
    require_once __DIR__ . '/../../../inc/lib/authorization.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `level` INT, `status` INT, `money` VARCHAR(100), `rubies` VARCHAR(100), `forumpost` DECIMAL(65,0)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_forum` (`id` INT PRIMARY KEY AUTO_INCREMENT, `id_user` INT, `type` VARCHAR(10), `mother` INT, `time` INT, `time_obnov` INT, `visit` TEXT, `name` VARCHAR(30), `msg` TEXT, `locked` INT DEFAULT 0, `otvet` INT DEFAULT 0) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_forum_visit` (`id_forum` INT NOT NULL, `id_user` INT NOT NULL, PRIMARY KEY (`id_forum`,`id_user`)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 'author', 35, 0, '100', '100', 0)");
    \db_query("INSERT INTO `kolhoz_forum` VALUES (1, 3, 'razdel', 0, 0, 0, '', 'section', '', 0, 0), (2, 3, 'tema', 1, 0, 0, '', 'topic', '', 0, 0), (3, 3, 'komm', 2, 0, 0, '', '', 'first', 0, 0)");
    \db_query('INSERT INTO `kolhoz_forum_visit` VALUES (2,4)');
    $mode=$argv[1] ?? '';
    if ($mode==='fail_topic') \db_query('ALTER TABLE `kolhoz_forum` ADD CONSTRAINT `topic_limit` CHECK (`time_obnov`=0)');
    if ($mode==='fail_visit') \db_query('ALTER TABLE `kolhoz_forum_visit` ADD CONSTRAINT `visit_limit` CHECK (`id_user`<>3)');
    if ($mode==='fail_comment') \db_query("ALTER TABLE `kolhoz_forum` ADD CONSTRAINT `forum_limit` CHECK (`msg` <> 'hello')");
    if ($mode==='fail_rubies') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `rubies_limit` CHECK (CAST(`rubies` AS DECIMAL(65,0)) <= 100)");
    if ($mode==='fail_money') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `money_limit` CHECK (CAST(`money` AS DECIMAL(65,0)) <= 200)");
    if ($mode==='fail_counter') \db_query('ALTER TABLE `kolhoz_user` ADD CONSTRAINT `counter_limit` CHECK (`forumpost`=0)');
    if ($mode==='large') \db_query('UPDATE `kolhoz_user` SET `forumpost`=9007199254740993 WHERE `id`=3');
    if ($mode==='overflow') \db_query("UPDATE `kolhoz_user` SET `forumpost`='".str_repeat('9',65)."' WHERE `id`=3");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3'); $ku =& $GLOBALS['ku'];
    \db_query("UPDATE `kolhoz_user` SET `money` = '200' WHERE `id` = 3");
    $_SESSION=[]; $_GET=['forum'=>2,'add'=>'ok']; $_POST=['msg'=>'hello','once'=>\action_token_issue(3, 'forum_reply:2')]; $time=123;
    $source=file_get_contents(__DIR__ . '/../../../inc/forum.php');
    $source=str_replace(['include_once"inc/golos.php";', "include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';"], '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `money`, `rubies`, `forumpost` FROM `kolhoz_user` WHERE `id` = 3');
        $row['updated']=\db_val('SELECT `time_obnov` FROM `kolhoz_forum` WHERE `id`=2');
        $row['old_visit']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_forum_visit` WHERE `id_forum`=2 AND `id_user`=4');
        $row['comments']=(int)\db_val("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `type` = 'komm'");
        echo json_encode($row);
    });
    try { eval('namespace ForumCommentHarness; ?>' . $source); } catch (\Throwable $e) {}
}
