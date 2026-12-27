<?php
namespace AnimalUpgradeHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $kind=$argv[1]; $mode=$argv[2];
    $ground=$kind==='pet' ? 'kolhoz_petground' : 'kolhoz_treeground';
    \db_query('CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, money DECIMAL(65,6)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$ground` (id INT PRIMARY KEY, id_user INT, id_pet INT, level INT) ENGINE=InnoDB");
    \db_query('INSERT INTO kolhoz_user VALUES (3,500000)');
    \db_query("INSERT INTO `$ground` VALUES (1,3,1,18),(2,3,0,18),(3,4,1,18),(4,3,1,20)");
    $ku=\db_row('SELECT * FROM kolhoz_user WHERE id=3');
    if ($mode==='stale_money') $ku['money']=0;
    if ($mode==='low') { \db_query('UPDATE kolhoz_user SET money=20000.5'); $ku['money']='20000.5'; }
    if ($mode==='stale_low') \db_query('UPDATE kolhoz_user SET money=20000.5');
    if ($mode==='fail') \db_query("ALTER TABLE `$ground` ADD CHECK (id!=1 OR level!=20)");
    $_GET=['level_all'=>match($mode) {'empty'=>2,'foreign'=>3,'max'=>4,default=>1}];
    $_SESSION=[];
    function mutate(): void {
        global $mode,$ground;
        if ($mode==='level') \db_query("UPDATE `$ground` SET level=19 WHERE id=1");
        if ($mode==='sold') \db_query("UPDATE `$ground` SET id_pet=0 WHERE id=1");
    }
    function db_tx($fn) { mutate(); return \db_tx($fn); }
    function animal_upgrade_all($uid,$kind,$id,$authorize=null) { mutate(); return \animal_upgrade_all($uid,$kind,$id,$authorize); }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; }
    $failed=false;
    ob_start();
    register_shutdown_function(static function () use ($ground,&$failed) {
        ob_end_clean();
        echo json_encode([\db_val('SELECT money FROM kolhoz_user WHERE id=3'),\db_all("SELECT id,id_pet,level FROM `$ground` ORDER BY id"),$_SESSION['no_money'] ?? null,$failed]);
    });
    $file=$kind==='pet' ? 'level_all.php' : 't_level_all.php';
    try { eval('namespace AnimalUpgradeHarness; ?>'.str_replace('__DIR__',var_export(realpath(__DIR__.'/../../../inc'),true),file_get_contents(__DIR__.'/../../../inc/'.$file))); }
    catch (\RuntimeException $e) { $failed=true; }
}
