<?php
final class MineCleanTest extends \PHPUnit\Framework\TestCase
{
    private function clean(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/mine/clean.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentRubiesCannotClear(): void
    {
        $row=$this->clean('balance');
        $this->assertSame('1', $row['rubies']);
        $this->assertSame('7', $row['mine']['id_plant2']);
        $this->assertSame('2', $row['count_cp2']);
    }

    public function testPaidAndFreeClearingPreservePriceAndOwnership(): void
    {
        foreach (['' => '80', 'free' => '100'] as $mode => $rubies) {
            $row=$this->clean($mode);
            $this->assertSame($rubies, $row['rubies']);
            $this->assertSame('0', $row['mine']['id_plant2']);
            $this->assertSame('7', $row['other']['id_plant2']);
            $this->assertSame('3', $row['count_cp2']);
        }
    }

    public function testUpdateFailureRollsBackPaymentAndClearing(): void
    {
        $row=$this->clean('fail');
        $this->assertSame('100', $row['rubies']);
        $this->assertSame('7', $row['mine']['id_plant2']);
        $this->assertSame('2', $row['count_cp2']);
    }
}
