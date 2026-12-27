<?php
declare(strict_types=1);

final class CronEconomyVariablesTest extends HttpTestCase
{
    private function runGardener(string $script): string
    {
        $env = getenv();
        $env['DB_NAME'] = 'kolhoz_test';
        $command = [PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'auto_prepend_file=' . __DIR__ . '/../Support/test_db_guard.php', __DIR__ . '/../../_cron/' . $script];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, sys_get_temp_dir(), $env);
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $output . $error);
        return $error;
    }

    public function testPlantingWithoutEquipmentUsesFullPriceWithoutWarnings(): void
    {
        foreach ([2, 3] as $gardener) {
            self::resetDb();
            $db = self::db();
            $db->query('UPDATE kolhoz_user SET gardener=0');
            $db->query("UPDATE kolhoz_user SET gardener='$gardener', garden_time=" . (time()+3600) . ", last_plant=5, seeder=0, cultivator=0, money='100', rating='0', expdouble='Mon' WHERE id=3");
            $db->query('DELETE FROM kolhoz_ground WHERE id_user=3');
            $db->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (3,0,'1',0)");
            $error = $this->runGardener('g' . $gardener . '.php');
            self::assertSame('90.000000', (string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
            self::assertSame('5', (string)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user=3'));
            self::assertStringNotContainsString('"kind":"php_error"', $error, $error);
        }
    }
    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    public function testCultivationAndFertilisingWithoutEquipmentHaveNoWarnings(bool $bonus): void
    {
        foreach ([2, 3] as $gardener) {
            self::resetDb();
            $db = self::db();
            $db->query('UPDATE kolhoz_user SET gardener=0');
            $db->query("UPDATE kolhoz_user SET gardener='$gardener', garden_time=" . (time()+3600) . ", last_plant=5, last_soil=1, seeder=0, cultivator=0, soiler=0, money='100', rating='0' WHERE id=3");
            $db->query('DELETE FROM kolhoz_ground WHERE id_user=3');
            $db->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,soil,time,time_soil,time_water) VALUES (3,0,'0','0',0,0,0), (3,5,'1','0'," . (time()+3600) . ",0," . (time()+3600) . ")");
            $this->setUser('t_mid', ['expdouble'=>test_bonus_day($bonus)]);
            $error = $this->runGardener('g' . $gardener . '.php');
            self::assertStringNotContainsString('"kind":"php_error"', $error, $error);
            self::assertSame('5', (string)$this->dbValue('SELECT id_plant FROM kolhoz_ground WHERE id_user=3 ORDER BY id LIMIT 1'));
            self::assertSame($gardener === 3 ? '89.000000' : '90.000000', (string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
            self::assertSame((($gardener === 3 ? 311 : 301) * ($bonus ? 2 : 1)).'.000000', (string)$this->dbValue('SELECT rating FROM kolhoz_user WHERE id=3'));
            if ($gardener === 3) self::assertSame('1', (string)$this->dbValue('SELECT soil FROM kolhoz_ground WHERE id_user=3 ORDER BY id DESC LIMIT 1'));
        }
    }

    public function testEquipmentIsRecomputedForEachPlayer(): void
    {
        foreach ([2, 3] as $gardener) {
            self::resetDb();
            $db = self::db();
            $db->query('UPDATE kolhoz_user SET gardener=0');
            $db->query("UPDATE kolhoz_user SET gardener='$gardener', garden_time=" . (time()+3600) . ", last_plant=5, cultivator=0, soiler=0, money='100', rating='0', seeder=CASE id WHEN 2 THEN 10 ELSE 0 END WHERE id IN (2,3)");
            $db->query('DELETE FROM kolhoz_ground WHERE id_user IN (2,3)');
            $db->query("INSERT INTO kolhoz_ground (id_user,id_plant,cultivator,time) VALUES (2,0,'1',0),(3,0,'1',0)");
            $error = $this->runGardener('g' . $gardener . '.php');
            self::assertStringNotContainsString('"kind":"php_error"', $error, $error);
            self::assertSame('95.000000', (string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=2'));
            self::assertSame('90.000000', (string)$this->dbValue('SELECT money FROM kolhoz_user WHERE id=3'));
        }
    }

    public function testCalendarAndBonusesBelongToEachPlayer(): void
    {
        self::resetDb();
        $this->dbExec('UPDATE kolhoz_user SET gardener=0');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user IN (2,3)');
        $this->dbExec('UPDATE kolhoz_user SET gardener=1, garden_time=?, rating=0, irregate=0, hydropinics_time=0, time_drakon=0, time_shmel=0, scarecrow_time=?, vetriak_time=?, expdouble=? WHERE id=2', [time()+3600,time()+3600,time()+3600,date('D')]);
        $this->dbExec('UPDATE kolhoz_user SET gardener=1, garden_time=?, rating=0, irregate=0, hydropinics_time=0, time_drakon=0, time_shmel=0, scarecrow_time=?, vetriak_time=?, expdouble=? WHERE id=3', [time()+3600,time()+3600,time()+3600,date('D',time()+86400)]);
        $this->dbExec('DELETE FROM kolhoz_ground WHERE id_user IN (2,3)');
        $this->dbExec("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (2,5,'1',?,0),(3,5,'1',?,0)", [time()+3600,time()+3600]);
        $this->runGardener('g1.php');
        self::assertSame(50, (int)$this->dbValue('SELECT rating FROM kolhoz_user WHERE id=2'));
        self::assertSame(25, (int)$this->dbValue('SELECT rating FROM kolhoz_user WHERE id=3'));
    }

    public function testWateringUsesGuardedEquipmentValues(): void
    {
        self::resetDb();
        $db = self::db();
        $db->query('UPDATE kolhoz_user SET gardener=0');
        $db->query("UPDATE kolhoz_user SET gardener='1', garden_time=" . (time()+3600) . ", irregate=1, hydropinics_type=50, hydropinics_time=" . (time()+3600) . " WHERE id=3");
        $db->query('DELETE FROM kolhoz_ground WHERE id_user=3');
        $db->query("INSERT INTO kolhoz_ground (id_user,id_plant,soil,time,time_water) VALUES (3,5,'1'," . (time()+3600) . ",0)");
        $error = $this->runGardener('g1.php');
        self::assertStringNotContainsString('"kind":"php_error"', $error, $error);
        self::assertGreaterThan(time(), (int)$this->dbValue('SELECT time_water FROM kolhoz_ground WHERE id_user=3'));
    }

}
