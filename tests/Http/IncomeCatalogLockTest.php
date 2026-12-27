<?php

final class IncomeCatalogLockTest extends HttpTestCase
{
    public function testIncomeCanBeCollectedWhileAnotherPlayerReadsTheSamePrice(): void
    {
        require_once __DIR__.'/../../inc/db.php';
        require_once __DIR__.'/../../inc/lib/wallet.php';
        require_once __DIR__.'/../../inc/lib/pet_income.php';
        require_once __DIR__.'/../../inc/lib/tree_income.php';
        $old = $GLOBALS['db'] ?? null;
        $db = $GLOBALS['db'] = self::db();
        $reader = new mysqli(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        $timeout = (int)$this->dbValue('SELECT @@SESSION.innodb_lock_wait_timeout');
        try {
            $db->query('SET SESSION innodb_lock_wait_timeout = 1');
            foreach (['pet','tree'] as $kind) {
                $this->dbExec("UPDATE kolhoz_{$kind}ground SET id_pet=1, time_money2=14401 WHERE id_user=3 AND id=1");
                $reader->begin_transaction();
                self::assertSame(1, $reader->query("SELECT id FROM kolhoz_$kind WHERE id=1 FOR SHARE")->num_rows);
                $collect = $kind === 'pet' ? 'collect_pet_income' : 'collect_tree_income';
                self::assertTrue($collect(3, null, time(), 1, null));
                self::assertSame(1, (int)$this->dbValue("SELECT time_money2 FROM kolhoz_{$kind}ground WHERE id=1"));
                $reader->rollback();
            }
        } finally {
            $reader->rollback();
            $reader->close();
            $db->query("SET SESSION innodb_lock_wait_timeout = $timeout");
            $GLOBALS['db'] = $old;
        }
    }
}
