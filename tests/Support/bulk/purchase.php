<?php
namespace BulkPurchaseHarness {
    require dirname(__DIR__).'/test_db_guard.php';
    require __DIR__.'/../../../inc/db.php';
    require __DIR__.'/../../../inc/lib/wallet.php';
    \db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
    $kind=$argv[1]; $mode=$argv[2];
    $catalog=$kind==='pet' ? 'kolhoz_pet' : 'kolhoz_tree';
    $ground=$kind==='pet' ? 'kolhoz_petground' : 'kolhoz_treeground';
    \db_query('CREATE TEMPORARY TABLE kolhoz_user (id INT PRIMARY KEY, level INT, money DECIMAL(65,6)) ENGINE=InnoDB');
    \db_query("CREATE TEMPORARY TABLE `$catalog` (id INT PRIMARY KEY, level INT, cena INT) ENGINE=InnoDB");
    \db_query("CREATE TEMPORARY TABLE `$ground` (id INT PRIMARY KEY, id_user INT, id_pet INT, time_money INT DEFAULT 0, time_money2 INT DEFAULT 0, last_rf INT DEFAULT 0) ENGINE=InnoDB");
    \db_query('INSERT INTO kolhoz_user VALUES (3,99,1000)');
    \db_query("INSERT INTO `$catalog` VALUES (1,30,100)");
    \db_query("INSERT INTO `$ground` (id,id_user,id_pet) VALUES (1,3,0),(2,3,0),(3,3,9),(4,4,0)");
    $ku=\db_row('SELECT * FROM kolhoz_user WHERE id=3');
    if ($mode==='stale_money') $ku['money']=0;
    if ($mode==='restricted') \db_query('UPDATE kolhoz_user SET level=25 WHERE id=3');
    if ($mode==='stale_level') \db_query('UPDATE kolhoz_user SET level=1 WHERE id=3');
    if ($mode==='low') { \db_query('UPDATE kolhoz_user SET money=150.5 WHERE id=3'); $ku['money']='150.5'; }
    if ($mode==='fail') \db_query("ALTER TABLE `$ground` ADD CHECK (id_pet!=1)");
    $GLOBALS['ku'] =& $ku;
    $time=123456;
    $_GET=$kind==='pet' ? ['mypetfarm'=>1,'buy_all'=>1,'select'=>1,'ok'=>1] : ['mytreefarm'=>1,'buy_tree_all'=>1,'select'=>1,'ok'=>1];
    function mutate(): void {
        global $mode,$catalog,$ground;
        if ($mode==='price') \db_query("UPDATE `$catalog` SET cena=200 WHERE id=1");
        if ($mode==='slots') \db_query("INSERT INTO `$ground` (id,id_user,id_pet) VALUES (5,3,0)");
    }
    // Управляемая смена состояния между чтением страницы и началом покупки.
    function db_tx($fn) { mutate(); return \db_tx($fn); }
    function animal_bulk_purchase($uid,$kind,$selected,$time,$authorize=null) { mutate(); return \animal_bulk_purchase($uid,$kind,$selected,$time,$authorize); }
    function action_token_consume_tx($uid,$scope,$token): bool { return true; }
    function csrf_check() {} function passgen() { return 'test'; }
    function no_money($n) { $_SESSION['no_money']=$n; throw new \LogicException('Отказ'); }
    function podtv($a,$b) { throw new \LogicException('Подтверждение'); }
    $_SESSION=[];
    ob_start();
    register_shutdown_function(static function () use ($ground) {
        ob_end_clean();
        echo json_encode([\db_val('SELECT money FROM kolhoz_user WHERE id=3'),\db_all("SELECT id,id_pet,time_money,time_money2,last_rf FROM `$ground` ORDER BY id"),$_SESSION['no_money'] ?? null]);
    });
    $file=$kind==='pet' ? 'buy_animal_all.php' : 'buy_tree_all.php';
    try { eval('namespace BulkPurchaseHarness; ?>'.str_replace('__DIR__',var_export(realpath(__DIR__.'/../../../inc'),true),file_get_contents(__DIR__.'/../../../inc/'.$file))); }
    catch (\RuntimeException|\LogicException $e) {}
}
