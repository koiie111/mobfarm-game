<?php
final class NickPurchaseTest extends \PHPUnit\Framework\TestCase
{
    private function change(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/profile/nick.php').' '.escapeshellarg($mode);
        exec($cmd,$output,$status); $this->assertSame(0,$status);
        $row=json_decode(implode("\n",$output),true); $this->assertIsArray($row); return $row;
    }

    public function testCurrentBalanceIsRequired(): void
    {
        $row=$this->change('balance');
        $this->assertSame('OldName',$row['nick']);
        $this->assertSame('1',$row['rubies']);
    }

    public function testValidChangeAndConflictingName(): void
    {
        $row=$this->change(''); $this->assertSame('NewName',$row['nick']); $this->assertSame('400',$row['rubies']);
        $row=$this->change('taken'); $this->assertSame('OldName',$row['nick']); $this->assertSame('500',$row['rubies']);
    }

    public function testFailedRenameRollsBackPayment(): void
    {
        $row=$this->change('fail'); $this->assertSame('OldName',$row['nick']); $this->assertSame('500',$row['rubies']);
    }

    public function testConcurrentUniqueNickConflictRollsBackPayment(): void
    {
        $row=$this->change('race'); $this->assertSame('OldName',$row['nick']); $this->assertSame('500',$row['rubies']);
    }
}
