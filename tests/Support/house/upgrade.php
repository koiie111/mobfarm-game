<?php
namespace HouseEconomyHarness {
    function csrf_check() {} function csrf_q() { return ''; } function err_game($s) {}
    require dirname(__DIR__).'/test_db_guard.php'; require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `level` INT, `house` VARCHAR(30), `nail` VARCHAR(30), `board` VARCHAR(30), `brick` VARCHAR(30), `voilok` VARCHAR(30)) ENGINE=InnoDB');
    $mode=$argv[1] ?? '';
    if ($mode==='level5') \db_query("INSERT INTO `kolhoz_user` VALUES (3,45,'5','400','450','150','100')");
    elseif ($mode==='missing_brick') \db_query("INSERT INTO `kolhoz_user` VALUES (3,45,'2','400','200','0','0')");
    elseif ($mode==='empty') \db_query("INSERT INTO `kolhoz_user` VALUES (3,45,'0','0','0','0','0')");
    else \db_query("INSERT INTO `kolhoz_user` VALUES (3,45,'0','50','100','0','0')");
    if ($mode==='wide') { \db_query('ALTER TABLE `kolhoz_user` MODIFY `nail` DECIMAL(65,0), MODIFY `board` DECIMAL(65,0)'); \db_exec('UPDATE `kolhoz_user` SET `nail`=? WHERE `id`=3', ['1'.str_repeat('0',64)]); }
    $ku=\db_row('SELECT * FROM `kolhoz_user` WHERE `id`=3'); $GLOBALS['ku'] =& $ku;
    if ($mode==='stale_level') \db_query("UPDATE `kolhoz_user` SET `house`='1' WHERE `id`=3");
    if ($mode==='stale') \db_query("UPDATE `kolhoz_user` SET `nail`='0' WHERE `id`=3");
    if ($mode==='fail') \db_query("ALTER TABLE `kolhoz_user` ADD CONSTRAINT `house_limit` CHECK (`house`='0')");
    $_GET=['level'=>'ok']; $_SESSION=[];
    $source=file_get_contents(__DIR__.'/../../../inc/house.php'); $source=str_replace("include_once 'inc/foot.php';",'', $source);
    // После успешного улучшения обработчик завершает запрос сразу после Location.
    ob_start();
    register_shutdown_function(static function (): void {
        ob_end_clean();
        echo json_encode(\db_row('SELECT `house`,`nail`,`board`,`brick`,`voilok` FROM `kolhoz_user` WHERE `id`=3'));
    });
    try { eval('namespace HouseEconomyHarness; ?>'.$source); } catch (\RuntimeException $e) {}
}
