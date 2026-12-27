<?php
final class QuestEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function claim(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/quest/reward.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testSingleAndFractionalAllUseCurrentBalanceAndOnlyEligibleStock(): void
    {
        $this->assertSame(['23','3','10'],$this->claim('single'));
        $this->assertSame(['27.5','0','10'],$this->claim('all'));
        $this->assertSame(['27.5','0','10'],$this->claim('repeat'));
        $this->assertSame(['20','5','10'],$this->claim('unknown'));
    }
    public function testDuplicateTasksUseEachRowInCatalogOrder(): void
    {
        $this->assertSame(['30', null, '10'], $this->claim('duplicate_single'));
        $this->assertSame(['27.5', '0', '10'], $this->claim('duplicate_all'));
    }
    public function testFailedRewardRollsBackStock(): void
    {
        $this->assertSame(['20','5','10'],$this->claim('fail'));
        $this->assertSame(['20','5','10'],$this->claim('third'));
    }
}
