<?php
namespace StationHarness {
    function db_querll($sql, array $params=[]) { return \db_query($sql,$params); }
    function db_exec($sql, array $params=[]) { if (($GLOBALS['mode'] ?? '') === 'fail' && stripos($sql, 'UPDATE `kolhoz_collective_heli`') === 0) return -1; return \db_exec($sql,$params); }
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php'; require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `station` INT, `money` VARCHAR(100)) ENGINE=InnoDB');
    \db_query('CREATE TEMPORARY TABLE `kolhoz_collective_heli` (`id` INT PRIMARY KEY, `id_collective` INT, `heli` INT, `gaz` INT, `time` INT) ENGINE=InnoDB');
    \db_query("INSERT INTO `kolhoz_collective` VALUES (7,1,'1500.5')");
    \db_query('INSERT INTO `kolhoz_collective_heli` VALUES (1,7,1,0,1)');
    $mc=\db_row('SELECT * FROM `kolhoz_collective` WHERE `id`=7'); $GLOBALS['mc'] =& $mc;
    $GLOBALS['mode']=$argv[1] ?? '';
    if ($GLOBALS['mode'] === 'stale') \db_query("UPDATE `kolhoz_collective` SET `money`='0.5' WHERE `id`=7");
    if ($GLOBALS['mode'] === 'precision') \db_query("UPDATE `kolhoz_collective` SET `money`='1500.1234567' WHERE `id`=7");
    if ($GLOBALS['mode'] === 'full') \db_query("UPDATE `kolhoz_collective` SET `money`='250100.5' WHERE `id`=7");
    $source=file_get_contents(__DIR__.'/../../../inc/station_act.php');
    try { eval('namespace StationHarness; ?>'.$source); } catch (\RuntimeException $e) {}
    echo json_encode([\db_row('SELECT `money` FROM `kolhoz_collective` WHERE `id`=7')['money'],\db_row('SELECT `gaz` FROM `kolhoz_collective_heli` WHERE `id`=1')['gaz']]);
}
