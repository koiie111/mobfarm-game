<?php
final class NextLevelTest extends \PHPUnit\Framework\TestCase
{
    private function level(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/level/run.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testExplicitPlayerAndOuterRollbackKeepTheirOwnSnapshots(): void
    {
        $row=$this->level('foreign');
        self::assertSame('1200',$row['snapshot']['money']);
        self::assertSame('107',$row['snapshot']['rubies']);
        self::assertSame('2',$row['snapshot']['level']);
        self::assertSame(['id'=>999,'money'=>'77','rubies'=>'88','level'=>9],$row['global']);
        $row=$this->level('outer');
        self::assertSame('1',$row['snapshot']['level']);
        self::assertSame('1000',$row['snapshot']['money']);
        self::assertSame('100',$row['snapshot']['rubies']);
        self::assertSame('1',$row['level']);
        self::assertSame(0,$row['mail']);
    }

    public function testLevelAndReferralAwardsPreserveConcurrentBalances(): void
    {
        $row=$this->level('balance');
        $this->assertSame('2', $row['level']);
        $this->assertSame('2200', $row['money']);
        $this->assertSame('207', $row['rubies']);
        $this->assertSame('32000', $row['ref']['money']);
        $this->assertSame('250', $row['ref']['rubies']);
        $this->assertSame(1, $row['mail']);
    }

    public function testDeletedReferrerDoesNotPreventPlayerLevel(): void
    {
        $row=$this->level('missing_ref');
        self::assertSame('2',$row['level']);
        self::assertSame('1200',$row['money']);
        self::assertSame('107',$row['rubies']);
        self::assertNull($row['ref']);
        self::assertSame(0,$row['mail']);
        $row=$this->level('missing_inviter');
        self::assertSame('44',$row['level']);
        self::assertSame('5400',$row['money']);
        self::assertSame('107',$row['rubies']);
        self::assertSame(0,$row['mail']);
    }

    public function testAlreadyCompletedLevelDoesNotPayAgain(): void
    {
        $row=$this->level('level');
        $this->assertSame('1000', $row['money']);
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('1000', $row['ref']['money']);
        $this->assertSame('100', $row['ref']['rubies']);
        $this->assertSame(0, $row['mail']);
    }

    public function testMailFailureRollsBackLevelAndReferralAwards(): void
    {
        $row=$this->level('fail');
        $this->assertSame('1', $row['level']);
        $this->assertSame('1000', $row['money']);
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('1000', $row['ref']['money']);
        $this->assertSame('100', $row['ref']['rubies']);
        $this->assertSame(0, $row['mail']);
    }
    public function testAwardsPreserveWideFractionalBalances(): void
    {
        $row=$this->level('wide');
        $this->assertSame('1'.str_repeat('0',36).'200.5', $row['money']);
        $this->assertSame('1'.str_repeat('0',38).'7.25', $row['rubies']);
        $this->assertSame('1'.str_repeat('0',34).'30000.5', $row['ref']['money']);
        $this->assertSame('1'.str_repeat('0',37).'50.25', $row['ref']['rubies']);
    }

    public function testOverflowRollsBackLevelAndReferral(): void
    {
        $row=$this->level('overflow');
        $this->assertSame('1', $row['level']);
        $this->assertSame(str_repeat('9',59).'.5', $row['money']);
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('1000', $row['ref']['money']);
        $this->assertSame(0, $row['mail']);
    }

}
