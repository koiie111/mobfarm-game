<?php
namespace QuizHarness {
    function vremja($v) { return ''; }
    function random_int($a,$b) {
        if ($b < $a) throw new \ValueError();
        return $a === 0 ? $b : $a;
    }
    function strlen2($value) { return mb_strlen($value); }
    function plus_money($n) { \db_query('UPDATE `kolhoz_user` SET `money` = CAST(`money` AS DECIMAL(65,0)) + ? WHERE `id` = ?',[$n,$GLOBALS['ku']['id']]); return $GLOBALS['ku']['money']+$n; }
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `money` VARCHAR(100), `rubies` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_chat` (`id` INT PRIMARY KEY AUTO_INCREMENT, `id_user` INT, `type` VARCHAR(10), `mother` INT, `umnik_st` INT, `vopros` INT, `time` INT, `msg` TEXT) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `chat_vopros` (`id` INT PRIMARY KEY, `vopros` VARCHAR(100), `otvet` VARCHAR(100)) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3,'viewer','100','100'),(4,'winner','200','200')");
    $time=time();
    \db_query("INSERT INTO `kolhoz_chat` VALUES (621,2,'room',0,0,0,?,'room'),(622,2,'komm',621,1,1,?,'question'),(623,4,'komm',621,0,0,?,'answer')",[$time,$time,$time]);
    \db_query("INSERT INTO `chat_vopros` VALUES (1,'question','answer')");
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    $post=['time'=>$time]; $set=[]; $chat=['id'=>621];
    $mode=$argv[1] ?? '';
    if (in_array($mode, ['first','empty'], true)) {
        \db_exec('DELETE FROM kolhoz_chat WHERE mother=621');
        if ($mode === 'empty') \db_exec('DELETE FROM chat_vopros');
    }
    if ($mode === 'invalid_stage') \db_exec('UPDATE kolhoz_chat SET umnik_st=8 WHERE id=622');
    if ($mode === 'fail') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `quiz_test` CHECK (`id` <> 4 OR CAST(`money` AS UNSIGNED) <= 200)");
    $source=file_get_contents(__DIR__.'/../../../inc/umnik.php');
    ob_start(); try { eval('namespace QuizHarness; ?>'.$source); if ($mode === 'repeat') eval('namespace QuizHarness; ?>'.$source); } catch (\RuntimeException $e) {} ob_end_clean();
    if (in_array($mode, ['first','empty'], true)) {
        echo json_encode(\db_all('SELECT vopros FROM kolhoz_chat WHERE mother=621'));
        exit;
    }
    echo json_encode([\db_row('SELECT `money`,`rubies` FROM `kolhoz_user` WHERE `id`=3'),\db_row('SELECT `money`,`rubies` FROM `kolhoz_user` WHERE `id`=4'),\db_row('SELECT COUNT(*) AS n FROM `kolhoz_chat` WHERE `mother`=621 AND `umnik_st`=4')['n']]);
}
