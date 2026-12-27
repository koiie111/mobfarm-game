<?php
// Только дочерний процесс анонимного теста: никаких данных игрока не печатает.
declare(strict_types=1);
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/catalog.php';
if (getenv('DB_NAME')!=='kolhoz_test') exit(2);
if (!db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test')) exit(3);
$cache=new CatalogCache($GLOBALS['db'],'concurrency-fixture',$argv[1],false);
echo "READY\n"; flush();
$rows=$cache->get('plant');
echo (($rows[5]['name'] ?? null)==='Synthetic after commit' ? "NEW\n" : "STALE\n");
