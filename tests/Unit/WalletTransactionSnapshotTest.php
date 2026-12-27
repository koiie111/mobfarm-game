<?php
require_once __DIR__.'/../../inc/db.php';
require_once __DIR__.'/../../inc/lib/wallet.php';
final class WalletTransactionSnapshotTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        $this->assertSame('kolhoz_test',TEST_DB_NAME);
        $this->assertNotFalse(db_connect(TEST_DB_HOST,TEST_DB_USER,TEST_DB_PASSWORD,TEST_DB_NAME));
        db_query('CREATE TEMPORARY TABLE `kolhoz_user` (`id` INT PRIMARY KEY, `money` VARCHAR(100)) ENGINE=InnoDB');
        db_query('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `money` BIGINT) ENGINE=InnoDB');
        db_query("INSERT INTO `kolhoz_user` VALUES (3,'100'),(4,'200')"); db_query('INSERT INTO `kolhoz_collective` VALUES (7,100)');
        $GLOBALS['ku']=['id'=>3,'money'=>'100']; $GLOBALS['ank']=['id'=>3,'money'=>'100']; $GLOBALS['mc']=['id'=>7,'money'=>'100'];
    }
    protected function tearDown(): void { unset($GLOBALS['ku'], $GLOBALS['ank'], $GLOBALS['mc']); }
    public function testOuterFalseRestoresOnlyWalletFields(): void
    {
        $result=db_tx(function () {
            wallet_spend(3,'money',10); wallet_add(3,'money',5); ct_wallet_add(7,'money',5);
            $this->assertSame('95', (string)$GLOBALS['ku']['money']); $this->assertSame('105', (string)$GLOBALS['mc']['money']);
            $GLOBALS['ku']['name']='kept'; return false;
        });
        $this->assertFalse($result); $this->assertSame('100',(string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        $this->assertSame('100',(string)$GLOBALS['ku']['money']); $this->assertSame('100',(string)$GLOBALS['ank']['money']);
        $this->assertSame('100',(string)$GLOBALS['mc']['money']); $this->assertSame('kept',$GLOBALS['ku']['name']);
    }
    public function testOuterExceptionRestoresMissingFieldsAndAliases(): void
    {
        unset($GLOBALS['ku']['money']); $GLOBALS['ank'] =& $GLOBALS['ku'];
        try { db_tx(function () { wallet_spend(3,'money',10); wallet_adjust(3,'money',5); ct_wallet_add(7,'money',5); throw new RuntimeException('rollback'); }); $this->fail('Expected rollback'); }
        catch (RuntimeException $e) { $this->assertSame('rollback',$e->getMessage()); }
        $this->assertArrayNotHasKey('money',$GLOBALS['ku']); $this->assertArrayNotHasKey('money',$GLOBALS['ank']);
        $this->assertSame('100',(string)$GLOBALS['mc']['money']); $this->assertSame('100',(string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        unset($GLOBALS['ank']);
    }
    public function testNestedFalseAndCaughtExceptionCanCommit(): void
    {
        db_tx(function () {
            $this->assertFalse(db_tx(function () { wallet_spend(3,'money',10); return false; }));
            try { db_tx(function () { wallet_add(3,'money',5); throw new RuntimeException('caught'); }); } catch (RuntimeException $e) {}
            ct_wallet_add(7,'money',5); return true;
        });
        $this->assertSame('95',(string)db_val('SELECT `money` FROM `kolhoz_user` WHERE `id`=3'));
        $this->assertSame('95',(string)$GLOBALS['ku']['money']); $this->assertSame('105',(string)$GLOBALS['mc']['money']);
    }
    public function testDifferentIdentityIsNotOverwrittenOnRollback(): void
    {
        db_tx(function () { wallet_spend(3,'money',10); $GLOBALS['ku']=['id'=>4,'money'=>'200']; return false; });
        $this->assertSame(['id'=>4,'money'=>'200'],$GLOBALS['ku']); $this->assertSame('100',(string)$GLOBALS['ank']['money']);
    }
    public function testStandaloneAndSecondIdentitySnapshots(): void
    {
        wallet_spend(3,'money',10);
        $this->assertSame('90',(string)$GLOBALS['ku']['money']);
        $GLOBALS['ank']=['id'=>4,'money'=>'200'];
        db_tx(function () { wallet_adjust(4,'money',10); $this->assertSame('210',(string)$GLOBALS['ank']['money']); return false; });
        $this->assertSame('200',(string)$GLOBALS['ank']['money']);
        $this->assertSame('90',(string)$GLOBALS['ku']['money']);
        $this->assertFalse(db_tx_on_rollback(static function () {}));
        $this->assertFalse(db_tx_on_commit(static function () {}));
    }
    public function testCommitAndRollbackCallbacksFollowOuterTransaction(): void
    {
        $events=[];
        db_tx(function () use (&$events) {
            db_tx_on_commit(function () use (&$events) { $events[]='commit'; });
            db_tx_on_rollback(function () use (&$events) { $events[]='rollback'; });
            return true;
        });
        $this->assertSame(['commit'],$events);
        db_tx(function () use (&$events) {
            db_tx_on_rollback(function () use (&$events) { $events[]='first'; });
            db_tx_on_rollback(function () use (&$events) { $events[]='second'; }); return false;
        });
        $this->assertSame(['commit','second','first'],$events);
    }
}
