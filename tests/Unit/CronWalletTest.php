<?php
final class CronWalletTest extends \PHPUnit\Framework\TestCase
{
    private function runCron(string $mode, string $script = 'g1'): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/cron_wallet/run.php').' '.escapeshellarg($mode).' '.escapeshellarg($script);
        exec($cmd, $output, $status);
        $this->assertSame(0, $status);
        $row=json_decode(implode("\n", $output), true);
        $this->assertIsArray($row);
        return $row;
    }

    public function testWateringAccumulatesEachGroundAndPreservesCurrentRating(): void
    {
        $row=$this->runCron('stale');
        $this->assertSame('1010', $row['rating']);
        $this->assertSame('2', $row['vodoley']);
        $this->assertSame(2, $row['watered']);
    }

    public function testWateringAwardsBothGrounds(): void
    {
        $row=$this->runCron('');
        $this->assertSame('110', $row['rating']);
        $this->assertSame('2', $row['vodoley']);
        $this->assertSame(2, $row['watered']);
    }

    public function testG2WateringKeepsCurrentRatingAndAwardsBothGrounds(): void
    {
        $row=$this->runCron('stale', 'g2');
        $this->assertSame('1010', $row['rating']);
        $this->assertSame(2, $row['watered']);
    }

    public function testG2DoesNotPlantWithoutCurrentMoney(): void
    {
        $row=$this->runCron('plant', 'g2');
        $this->assertSame('0', $row['money']);
        $this->assertSame(0, $row['planted']);
        $this->assertSame('100', $row['rating']);
    }

    public function testG2PaysAndAwardsBothPlantedGrounds(): void
    {
        $row=$this->runCron('plant_ok', 'g2');
        $this->assertSame('0', $row['money']);
        $this->assertSame(2, $row['planted']);
        $this->assertSame('104', $row['rating']);
    }

    public function testG2AwardsBothCultivatedGrounds(): void
    {
        $row=$this->runCron('cultivate', 'g2');
        $this->assertSame('102', $row['rating']);
        $this->assertSame(2, $row['cultivated']);
        $this->assertSame(0, $row['planted']);
    }

    public function testG3DoesNotFertilizeWithoutCurrentMoney(): void
    {
        $row=$this->runCron('soil', 'g3');
        $this->assertSame('0', $row['money']);
        $this->assertSame(0, $row['fertilized']);
        $this->assertSame('100', $row['rating']);
    }

    public function testG3PaysAndAwardsBothFertilizedGrounds(): void
    {
        $row=$this->runCron('soil_ok', 'g3');
        $this->assertSame('0', $row['money']);
        $this->assertSame(2, $row['fertilized']);
        $this->assertSame('104', $row['rating']);
        $this->assertSame('2', $row['agronom']);
    }

    public function testG3WateringKeepsCurrentRatingAndAwardsBothGrounds(): void
    {
        $row=$this->runCron('stale', 'g3');
        $this->assertSame('1010', $row['rating']);
        $this->assertSame(2, $row['watered']);
    }

    public function testG3PlantingAndCultivation(): void
    {
        $row=$this->runCron('plant', 'g3');
        $this->assertSame('0', $row['money']);
        $this->assertSame(0, $row['planted']);
        $row=$this->runCron('plant_ok', 'g3');
        $this->assertSame('0', $row['money']);
        $this->assertSame(2, $row['planted']);
        $this->assertSame('104', $row['rating']);
        $row=$this->runCron('cultivate', 'g3');
        $this->assertSame('102', $row['rating']);
        $this->assertSame(2, $row['cultivated']);
    }
    public function testGardenersRollBackHarvestWhenGroundCannotBeCleared(): void
    {
        foreach (['g2','g3'] as $script) {
            $row=$this->runCron('harvest_fail', $script);
            $this->assertNull($row['stock']);
            $this->assertSame('0', $row['sadovod']);
            $this->assertSame(2, $row['planted']);
            $row=$this->runCron('harvest_fail_journal', $script);
            $this->assertNull($row['stock']);
            $this->assertSame('0', $row['sadovod']);
            $this->assertSame(2, $row['planted']);
        }
    }

    public function testGardenersKeepWarehouseOrigin(): void
    {
        foreach (['g2','g3'] as $script) {
            $row=$this->runCron('harvest_new', $script);
            $this->assertSame(['count'=>'20','shop'=>'0'], $row['stock']);
            $this->assertSame('20', $row['sadovod']);
            $row=$this->runCron('harvest_unknown', $script);
            $this->assertSame(['count'=>'25','shop'=>null], $row['stock']);
        }
    }

}
