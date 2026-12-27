<?php
final class MineBombTest extends \PHPUnit\Framework\TestCase
{
    private function bomb(string $action, string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/mine/bomb.php').' '.escapeshellarg($action).' '.escapeshellarg($mode);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testAwardsCurrentRatingForEachEligibleMine(): void
    {
        $row=$this->bomb('single', 'rating');
        $this->assertSame('201', $row['rating']);
        $this->assertSame(1, $row['bombed']);
        $row=$this->bomb('all', 'rating');
        $this->assertSame('202', $row['rating']);
        $this->assertSame('99.80', $row['energi']);
        $this->assertSame(2, $row['bombed']);
        $this->assertSame(0, $row['other']);
    }

    public function testAlreadyBombedMineIsNotAwardedAgain(): void
    {
        $row=$this->bomb('single', 'race');
        $this->assertSame('100', $row['rating']);
        $this->assertSame(1, $row['bombed']);
        $row=$this->bomb('all', 'race');
        $this->assertSame('101', $row['rating']);
        $this->assertSame(2, $row['bombed']);
    }

    public function testEnergyFailureRollsBackAllBombsAndExperience(): void
    {
        $row=$this->bomb('all', 'fail');
        $this->assertSame('100', $row['rating']);
        $this->assertSame('100.00', $row['energi']);
        $this->assertSame(0, $row['bombed']);
    }
}
