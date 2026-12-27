<?php
final class ProcessingTest extends \PHPUnit\Framework\TestCase
{
    private function process(int $action, string $mode = ''): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/processing/run.php').' '.$action.' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentHoneyCannotProduceKeys(): void
    {
        $row=$this->process(1, 'balance');
        $this->assertSame('0', $row['med']);
        $this->assertSame('20', $row['zkl']);
    }

    public function testCurrentKeysArePreservedAndRatesMatch(): void
    {
        foreach ([1 => [90, 31], 2 => [50, 35], 3 => [0, 40]] as $action => [$honey, $keys]) {
            $row=$this->process($action, 'keys');
            $this->assertSame((string)$honey, $row['med']);
            $this->assertSame((string)$keys, $row['zkl']);
        }
    }
    public function testWideKeyBalanceAndOverflow(): void
    {
        $row=$this->process(1,'wide');
        $this->assertSame('90',$row['med']);
        $this->assertSame('1'.str_repeat('0',38).'1',$row['zkl']);
        $row=$this->process(1,'overflow');
        $this->assertSame('100',$row['med']);
        $this->assertSame(str_repeat('9',65),$row['zkl']);
    }

}
