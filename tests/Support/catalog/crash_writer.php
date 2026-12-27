<?php
// Синтетический writer для проверки аварии до COMMIT в анонимной БД.
declare(strict_types=1);
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/catalog.php';
if (getenv('DB_NAME')!=='kolhoz_test') exit(2);
if (!db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test')) exit(3);
$cache=new CatalogCache($GLOBALS['db'],'crash-fixture',$argv[1],false);
db_tx(static function () use ($cache): void {
    db_exec('UPDATE kolhoz_plant SET name=? WHERE id=5',['Synthetic uncommitted']);
    $cache->invalidateAfterCommit('plant');
    echo "READY\n"; flush();
    sleep(30);
});
