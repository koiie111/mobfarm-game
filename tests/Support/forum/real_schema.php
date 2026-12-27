<?php
namespace ForumRealSchemaHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    if (getenv('MIGRATED_ECONOMY_TEST') !== '1') throw new \RuntimeException('Нужна отдельная мигрированная тестовая БД');
    function csrf_check() {} function antimat($value): string { return (string)$value; } function hsc($value): string { return (string)$value; }
    require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    require __DIR__.'/../../../inc/lib/authorization.php';
    require __DIR__.'/../../../inc/lib/action_token.php';
    session_start();
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_action_claim` (`token_hash` BINARY(32) PRIMARY KEY, `user_id` INT NOT NULL, `scope` VARCHAR(128) NOT NULL, `expires` INT NOT NULL) ENGINE=InnoDB');
    $mode=$argv[1] ?? 'ok'; $uid=1700000000+random_int(0,10000000); $section=$uid; $topic=$uid+1; $first=$uid+2; $time=1700000000;
    function must(bool $ok,string $why): void { if (!$ok) throw new \RuntimeException($why); }
    try {
        must(\db_exec("INSERT INTO `kolhoz_user` SET `id`=?, `nick`=?, `password`='fixture', `status`='0', `level`=35, `money`=200, `rubies`=100, `forumpost`=9007199254740993",[$uid,'fo_'.$uid])===1,'fixture user');
        foreach ([[$section,'razdel',0],[$topic,'tema',$section],[$first,'komm',$topic]] as [$id,$type,$mother]) must(\db_exec("INSERT INTO `kolhoz_forum` SET `id`=?, `id_user`=?, `type`=?, `mother`=?, `time`=0, `time_obnov`=0, `name`='fixture', `msg`='fixture'",[$id,$uid,$type,$mother])===1,'fixture forum');
        must(\db_exec('INSERT INTO `kolhoz_forum_visit` (`id_forum`,`id_user`) VALUES (?,?)',[$topic,$uid+1])===1,'fixture visit');
        if ($mode==='overflow') must(\db_exec('UPDATE `kolhoz_user` SET `forumpost`=? WHERE `id`=?',[str_repeat('9',65),$uid])===1,'fixture overflow');
        if ($mode==='fail_comment') must(\db_query("CREATE TRIGGER `forum_test_$uid` BEFORE INSERT ON `kolhoz_forum` FOR EACH ROW BEGIN IF NEW.`id_user`=$uid THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test forum failure'; END IF; END")===true,'fixture trigger');
        $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=?',[$uid]); $ku =& $GLOBALS['ku'];
        $_SESSION=[]; $_GET=['forum'=>$topic,'add'=>'ok']; $_POST=['msg'=>'hello','once'=>\action_token_issue($uid, 'forum_reply:'.$topic)]; $mcu=null; $mc=null;
        $source=file_get_contents(__DIR__.'/../../../inc/forum.php');
        $source=str_replace(['include_once"inc/golos.php";', "include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';"], '', $source);
        ob_start();
        register_shutdown_function(function () use ($uid,$section,$topic,$mode) {
            ob_end_clean();
            $user=\db_row('SELECT `money`,`rubies`,`forumpost` FROM `kolhoz_user` WHERE `id`=?',[$uid]);
            $user['comments']=(int)\db_val("SELECT COUNT(*) FROM `kolhoz_forum` WHERE `mother`=? AND `type`='komm'",[$topic]);
            $user['old_visit']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_forum_visit` WHERE `id_forum`=? AND `id_user`=?',[$topic,$uid+1]);
            if ($mode==='fail_comment') \db_query("DROP TRIGGER IF EXISTS `forum_test_$uid`");
            \db_exec('DELETE FROM `kolhoz_forum_visit` WHERE `id_forum` IN (?,?)',[$section,$topic]);
            \db_exec('DELETE FROM `kolhoz_forum` WHERE `id_user`=?',[$uid]); \db_exec('DELETE FROM `kolhoz_user` WHERE `id`=?',[$uid]);
            echo json_encode($user);
        });
        try { eval('namespace ForumRealSchemaHarness; ?>'.$source); }
        catch (\Throwable $e) {
            if ($mode==='ok' || !($e instanceof \RuntimeException)) throw $e;
        }
    } catch (\Throwable $e) {
        \db_query("DROP TRIGGER IF EXISTS `forum_test_$uid`"); \db_exec('DELETE FROM `kolhoz_forum_visit` WHERE `id_forum` IN (?,?)',[$section,$topic]);
        \db_exec('DELETE FROM `kolhoz_forum` WHERE `id_user`=?',[$uid]); \db_exec('DELETE FROM `kolhoz_user` WHERE `id`=?',[$uid]); throw $e;
    }
}
