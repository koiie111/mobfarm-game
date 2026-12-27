<?php
final class ZagsPurchaseTest extends \PHPUnit\Framework\TestCase
{
    private function propose(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/zags/run.php').' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testInsufficientCurrentRubiesDoNotBookWedding(): void
    {
        $row=$this->propose('balance');
        $this->assertSame('199', $row['rubies']);
        $this->assertSame(0, $row['bookings']);
        $this->assertSame(0, $row['mail']);
    }

    public function testConcurrentBookingDoesNotChargeTwice(): void
    {
        $row=$this->propose('race');
        $this->assertSame('500', $row['rubies']);
        $this->assertSame(1, $row['bookings']);
        $this->assertSame(0, $row['mail']);
    }

    public function testBookingAndMailAreAtomic(): void
    {
        $row=$this->propose('');
        $this->assertSame('300', $row['rubies']);
        $this->assertSame(1, $row['bookings']);
        $this->assertSame(2, $row['mail']);
        $row=$this->propose('fail');
        $this->assertSame('500', $row['rubies']);
        $this->assertSame(0, $row['bookings']);
        $this->assertSame(0, $row['mail']);
    }
}
