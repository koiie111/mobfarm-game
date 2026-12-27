<?php
require __DIR__ . '/test_db_guard.php';
if (getenv('MIGRATION_NUMERIC_TEST_ISOLATED') !== '1') exit(2);
if (!preg_match('/^kolhoz_test_numeric_[a-f0-9]{8}$/D', $argv[1] ?? '')) exit(2);
require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/lib/collective_recalculate.php';
require_once __DIR__ . '/../../inc/lib/collective_gos.php';
if (!db_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'kolhoz', getenv('DB_PASSWORD') ?: 'kolhoz', 'kolhoz_test')) exit(3);
$db->select_db($argv[1]);
try {
    if (($argv[2] ?? '') === 'recalculate') {
        echo collective_recalculate(4, 1800000000) ? '1' : '0';
    } elseif (($argv[2] ?? '') === 'gos') {
        echo db_tx(static function (): bool {
            if (db_row('SELECT `id` FROM `kolhoz_user` WHERE `id`=? FOR UPDATE', [3]) === null) return false;
            collective_gos_lock(3, 4);
            return db_exec('INSERT INTO `kolhoz_collective_rating_gos` (`id_user`,`id_collective`,`count`) VALUES (?,?,?)', [3,4,5]) === 1;
        }) ? '1' : '0';
    } elseif (($argv[2] ?? '') === 'finish') {
        echo db_tx(static function (): bool {
            if (db_exec("UPDATE `kolhoz_collective_gos` SET `active`='0' WHERE `id`=1 AND `active`='1'") !== 1) return false;
            return db_exec('DELETE FROM `kolhoz_collective_rating_gos`') >= 0;
        }) ? '1' : '0';
    } elseif (($argv[2] ?? '') === 'join') {
        echo db_exec('INSERT INTO `kolhoz_collective_user` (`id`,`id_user`,`id_collective`) VALUES (?,?,?)', [2,5,4]) === 1 ? '1' : '0';
    } else exit(2);
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage()); exit(1); }
