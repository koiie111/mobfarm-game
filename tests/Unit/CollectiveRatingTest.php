<?php
require_once __DIR__ . '/../../inc/db.php';
require_once __DIR__ . '/../../inc/functions.php';

final class CollectiveRatingTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        db_exec('CREATE TEMPORARY TABLE `kolhoz_collective` (`id` INT PRIMARY KEY, `rating` DECIMAL(30,6)) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE `kolhoz_collective_user` (`id` INT PRIMARY KEY, `id_user` INT, `id_collective` INT, `rating` DECIMAL(30,6)) ENGINE=InnoDB');
        db_exec('CREATE TEMPORARY TABLE `kolhoz_collective_rating` (`id` INT AUTO_INCREMENT PRIMARY KEY, `id_user` INT, `id_collective` INT, `count` DECIMAL(30,6), `time` INT) ENGINE=InnoDB');
        db_exec('INSERT INTO `kolhoz_collective` VALUES (1, 100)');
        db_exec('INSERT INTO `kolhoz_collective_user` VALUES (2, 3, 1, 20)');
        $GLOBALS['mc'] = ['id' => 1, 'rating' => '100'];
        $GLOBALS['mcu'] = ['id' => 2, 'rating' => '20'];
        $GLOBALS['ku'] = ['id' => 3];
        $GLOBALS['time'] = 123;
    }

    protected function tearDown(): void
    {
        db_exec('DROP TEMPORARY TABLE `kolhoz_collective_rating`, `kolhoz_collective_user`, `kolhoz_collective`');
        unset($GLOBALS['mc'], $GLOBALS['mcu'], $GLOBALS['ku'], $GLOBALS['time']);
    }

    public function testExplicitCreditUsesEachPlayerAndCollectiveInEitherOrder(): void
    {
        db_exec('INSERT INTO kolhoz_collective VALUES (4, 500)');
        db_exec('INSERT INTO kolhoz_collective_user VALUES (5, 6, 4, 50)');
        foreach ([[3,1,2,6,4,5], [6,4,5,3,1,2]] as [$u1,$c1,$m1,$u2,$c2,$m2]) {
            self::assertTrue(collective_rating_credit(1, $u1, $c1, $m1, 123));
            self::assertTrue(collective_rating_credit(2, $u2, $c2, $m2, 124));
        }
        self::assertSame('104.800000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=1'));
        self::assertSame('504.800000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=4'));
        self::assertSame('24.800000',(string)db_val('SELECT rating FROM kolhoz_collective_user WHERE id=2'));
        self::assertSame('54.800000',(string)db_val('SELECT rating FROM kolhoz_collective_user WHERE id=5'));
        self::assertSame('2',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=3 AND id_collective=1'));
        self::assertSame('2',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating WHERE id_user=6 AND id_collective=4'));
        self::assertSame('100',$GLOBALS['mc']['rating']);
        self::assertSame('20',$GLOBALS['mcu']['rating']);
        self::assertFalse(collective_rating_credit(1, 3, 4, 5, 123));
        self::assertSame('504.800000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=4'));
    }

    public function testTwoExplicitContextsKeepSnapshotsSeparateAndRollbackRepeatedCredits(): void
    {
        db_exec('INSERT INTO kolhoz_collective VALUES (4, 500)');
        db_exec('INSERT INTO kolhoz_collective_user VALUES (5, 6, 4, 50)');
        $a=['id'=>1,'rating'=>'100']; $am=['id'=>2,'rating'=>'20'];
        $b=['id'=>4,'rating'=>'500']; $bm=['id'=>5,'rating'=>'50'];
        db_tx(static function () use (&$a,&$am,&$b,&$bm) {
            collective_rating_credit_context(1,6,$b,$bm,123);
            collective_rating_credit_context(1,3,$a,$am,123);
            collective_rating_credit_context(1,6,$b,$bm,123);
            self::assertSame('101.600000',$a['rating']);
            self::assertSame('503.200000',$b['rating']);
            return false;
        });
        self::assertSame('100',$a['rating']); self::assertSame('20',$am['rating']);
        self::assertSame('500',$b['rating']); self::assertSame('50',$bm['rating']);
        self::assertSame('100',$GLOBALS['mc']['rating']); self::assertSame('20',$GLOBALS['mcu']['rating']);
        self::assertSame('0',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating'));
    }

    public function testExplicitSnapshotsRestoreOnOuterRollback(): void
    {
        $collective=['id'=>1,'rating'=>'100'];
        $member=['id'=>2];
        db_tx(static function () use (&$collective,&$member) {
            collective_rating_credit_context(1,3,$collective,$member,123);
            self::assertSame('101.600000',$collective['rating']);
            self::assertSame('21.600000',$member['rating']);
            return false;
        });
        self::assertSame('100',$collective['rating']);
        self::assertArrayNotHasKey('rating',$member);
        self::assertSame('100.000000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=1'));
    }

    public function testZeroExperienceDoesNotCreateHistory(): void
    {
        update_mc(0);
        self::assertSame('0',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating'));
        self::assertSame('100.000000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=1'));
        self::assertSame('20.000000',(string)db_val('SELECT rating FROM kolhoz_collective_user WHERE id=2'));
    }

    public function testOuterRollbackRestoresCollectiveAndMemberSnapshots(): void
    {
        foreach ([false,true] as $throws) {
            try {
                db_tx(static function () use ($throws) {
                    update_mc(1);
                    if ($throws) throw new RuntimeException('Проверочный откат');
                    return false;
                });
            } catch (RuntimeException $e) {
                self::assertSame('Проверочный откат',$e->getMessage());
            }
            self::assertSame('100',$GLOBALS['mc']['rating']);
            self::assertSame('20',$GLOBALS['mcu']['rating']);
            self::assertSame('100.000000',(string)db_val('SELECT rating FROM kolhoz_collective WHERE id=1'));
            self::assertSame('20.000000',(string)db_val('SELECT rating FROM kolhoz_collective_user WHERE id=2'));
            self::assertSame('0',(string)db_val('SELECT COUNT(*) FROM kolhoz_collective_rating'));
        }
    }

    public function testRepeatedFractionalAwardsAccumulateAgainstCurrentValues(): void
    {
        db_exec('UPDATE `kolhoz_collective` SET `rating` = 200 WHERE `id` = 1');
        db_exec('UPDATE `kolhoz_collective_user` SET `rating` = 30 WHERE `id` = 2');
        update_mc(0.5);
        update_mc(1.25);
        $this->assertSame('202.800000', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = 1'));
        $this->assertSame('32.800000', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = 2'));
        $this->assertSame('2.800000', (string)db_val('SELECT SUM(`count`) FROM `kolhoz_collective_rating`'));
        $this->assertSame('202.800000', (string)$GLOBALS['mc']['rating']);
        $this->assertSame('32.800000', (string)$GLOBALS['mcu']['rating']);
    }

    public function testMissingMembershipCannotPartiallyCreditCollective(): void
    {
        db_exec('DELETE FROM `kolhoz_collective_user` WHERE `id` = 2');
        update_mc(10);
        $this->assertSame('100.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = 1'));
        $this->assertSame('0', (string)db_val('SELECT COUNT(*) FROM `kolhoz_collective_rating`'));
    }

    public function testIntegerColumnsKeepDatabaseRounding(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` BIGINT');
        db_exec('ALTER TABLE `kolhoz_collective_user` MODIFY `rating` BIGINT');
        db_exec('ALTER TABLE `kolhoz_collective_rating` MODIFY `count` BIGINT');
        update_mc(0.5);
        update_mc(0.5);
        $this->assertSame('102', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = 1'));
        $this->assertSame('22', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = 2'));
        $this->assertSame('2', (string)db_val('SELECT SUM(`count`) FROM `kolhoz_collective_rating`'));
    }

    public function testStaleMembershipCannotCreditAnotherPlayerOrCollective(): void
    {
        foreach ([[4, 1], [3, 5]] as [$userId, $collectiveId]) {
            db_exec('UPDATE `kolhoz_collective_user` SET `id_user` = ?, `id_collective` = ? WHERE `id` = 2', [$userId, $collectiveId]);
            update_mc(10);
            $this->assertSame('100.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = 1'));
            $this->assertSame('20.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = 2'));
            $this->assertSame('0', (string)db_val('SELECT COUNT(*) FROM `kolhoz_collective_rating`'));
        }
    }

    public function testJournalFailureRollsBackOuterTransaction(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective_rating` DROP `time`');
        try {
            db_tx(function () { update_mc(10); });
            $this->fail('Ожидалась ошибка журнала');
        } catch (\RuntimeException $e) {
            $this->assertSame('Не удалось выполнить запрос к базе данных', $e->getMessage());
        }
        $this->assertSame('100.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id` = 1'));
        $this->assertSame('20.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id` = 2'));
    }
    public function testFullDecimalRangeAndIntegerRounding(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_user` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_rating` MODIFY `count` BIGINT');
        $initial='1'.str_repeat('0',39).'7';
        db_exec('UPDATE `kolhoz_collective` SET `rating`=? WHERE `id`=1',[$initial]);
        update_mc(0.5);
        $this->assertSame('1'.str_repeat('0',39).'8', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('21', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id`=2'));
        $this->assertSame('1', (string)db_val('SELECT `count` FROM `kolhoz_collective_rating` LIMIT 1'));
    }
    public function testFullRangeOverflowRollsBack(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` DECIMAL(65,0)');
        $max=str_repeat('9',65);
        db_exec('UPDATE `kolhoz_collective` SET `rating`=? WHERE `id`=1',[$max]);
        $thrown=false; try { update_mc(1); } catch (\RuntimeException $e) { $thrown=true; }
        $this->assertTrue($thrown, 'Переполнение должно откатиться');
        $this->assertSame($max, (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('20.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id`=2'));
        $this->assertSame('0', (string)db_val('SELECT COUNT(*) FROM `kolhoz_collective_rating`'));
    }
    public function testSmallFractionKeepsExistingSixDigitRounding(): void
    {
        update_mc(0.0000004);
        $this->assertSame('100.000001', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('0.000001', (string)db_val('SELECT `count` FROM `kolhoz_collective_rating` LIMIT 1'));
    }

    public function testLargeStringAwardNeverUsesFloat(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_user` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_rating` MODIFY `count` DECIMAL(65,0)');
        $amount='1'.str_repeat('0',39);
        update_mc($amount);
        $this->assertSame('16'.str_repeat('0',38), (string)db_val('SELECT `count` FROM `kolhoz_collective_rating` LIMIT 1'));
        $this->assertSame('16'.str_repeat('0',35).'100', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
    }

    public function testBigintAndJournalOverflowRollBack(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` BIGINT');
        db_exec('UPDATE `kolhoz_collective` SET `rating`=9223372036854775807 WHERE `id`=1');
        $thrown=false; try { update_mc(1); } catch (\RuntimeException $e) { $thrown=true; }
        $this->assertTrue($thrown);
        $this->assertSame('9223372036854775807', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('20.000000', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id`=2'));
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_user` MODIFY `rating` DECIMAL(65,0)');
        db_exec('ALTER TABLE `kolhoz_collective_rating` MODIFY `count` BIGINT');
        db_exec('UPDATE `kolhoz_collective` SET `rating`=100 WHERE `id`=1');
        $thrown=false; try { update_mc('10000000000000000000'); } catch (\RuntimeException $e) { $thrown=true; }
        $this->assertTrue($thrown);
        $this->assertSame('100', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('20', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id`=2'));
        $this->assertSame('0', (string)db_val('SELECT COUNT(*) FROM `kolhoz_collective_rating`'));
    }
    public function testSmallAndNegativeIntegerAwardsRoundAsBefore(): void
    {
        db_exec('ALTER TABLE `kolhoz_collective` MODIFY `rating` BIGINT');
        db_exec('ALTER TABLE `kolhoz_collective_user` MODIFY `rating` BIGINT');
        db_exec('ALTER TABLE `kolhoz_collective_rating` MODIFY `count` BIGINT');
        update_mc(0.1); update_mc(-0.5);
        $this->assertSame('99', (string)db_val('SELECT `rating` FROM `kolhoz_collective` WHERE `id`=1'));
        $this->assertSame('19', (string)db_val('SELECT `rating` FROM `kolhoz_collective_user` WHERE `id`=2'));
        $this->assertSame('-1', (string)db_val('SELECT SUM(`count`) FROM `kolhoz_collective_rating`'));
    }

}
