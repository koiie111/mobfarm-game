<?php
namespace ZagsHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    function err_game($value): void {}
    function no_rubies($value): void {}
    function msg_game($value): void {}
    function csrf_field(): string { return ''; }
    function db_querll($sql, array $params = []) {
        $result=\db_query($sql, $params);
        if (!empty($GLOBALS['booking_race']) && str_starts_with($sql, 'SELECT * FROM `zags` WHERE `avtor`=')) {
            $GLOBALS['booking_race']=false;
            \db_exec('INSERT INTO `zags` (`date`, `on`, `ona`, `avtor`) VALUES (?, ?, ?, ?)', [time()+1500, 'sender', 'recipient', 'sender']);
        }
        return $result;
    }
    require __DIR__ . '/../../../inc/db.php';
    require __DIR__ . '/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), 'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `nick` VARCHAR(30), `level` INT, `pol` INT, `rubies` VARCHAR(100), `brak` VARCHAR(30)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `zags` (`id` INT PRIMARY KEY AUTO_INCREMENT, `date` BIGINT DEFAULT 0, `on` VARCHAR(30), `ona` VARCHAR(30), `avtor` VARCHAR(30), `onyes` VARCHAR(10), `onayes` VARCHAR(10)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_mail` (`id` INT PRIMARY KEY AUTO_INCREMENT, `id_user` INT, `id_kont` INT, `msg` TEXT, `time` INT, `type` VARCHAR(5), `read` INT DEFAULT 0) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_user` VALUES (3, 'sender', 35, 1, '500', ''), (4, 'recipient', 35, 2, '0', '')");
    $GLOBALS['ku']=\db_row('SELECT * FROM `kolhoz_user` WHERE `id` = 3');
    $ku =& $GLOBALS['ku'];
    if (($argv[1] ?? '') === 'balance') \db_query("UPDATE `kolhoz_user` SET `rubies` = '199' WHERE `id` = 3");
    if (($argv[1] ?? '') === 'fail') \db_query('ALTER TABLE `kolhoz_mail` DROP `msg`');
    $GLOBALS['booking_race']=($argv[1] ?? '') === 'race';
    $_GET['action']=''; $_POST['name']='recipient'; $time=time();
    $source=file_get_contents(__DIR__ . '/../../../zags/zags.php');
    $source=str_replace("include_once 'inc/foot.php';", '', $source);
    ob_start();
    register_shutdown_function(function () {
        ob_end_clean();
        $row=\db_row('SELECT `rubies` FROM `kolhoz_user` WHERE `id` = 3');
        $row['bookings']=(int)\db_val('SELECT COUNT(*) FROM `zags`');
        $row['mail']=(int)\db_val('SELECT COUNT(*) FROM `kolhoz_mail`');
        echo json_encode($row);
    });
    try { eval('namespace ZagsHarness; ?>' . $source); } catch (\RuntimeException $e) {}
}
