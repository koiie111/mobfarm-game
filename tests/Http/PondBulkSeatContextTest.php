<?php
declare(strict_types=1);

final class PondBulkSeatContextTest extends HttpTestCase
{
    public function testMissingSeederDeclinesWithoutUndefinedDiscount(): void
    {
        self::resetDb();
        $fish=(int)$this->dbValue('SELECT id FROM kolhoz_fish ORDER BY id LIMIT 1');
        self::assertGreaterThan(0, $fish);
        $this->setUser('t_mid', ['level'=>30, 'seeder_f'=>0, 'last_plant_f'=>$fish, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
        $this->get('?f_myfarm', false);
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log === false) self::markTestSkipped('PHP_TEST_ERROR_LOG не задан');
        self::assertFileExists($log);
        clearstatcache(true, $log);
        $offset=filesize($log);
        $before=(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant != 0');
        $this->get('?f_myfarm&seat_all&t='.$this->csrfToken(), false);
        self::assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant != 0'));
        $tail=file_get_contents($log, false, null, $offset);
        self::assertIsString($tail);
        self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
    }

    public function testMissingSoilerDeclinesWithoutUndefinedBonus(): void
    {
        self::resetDb();
        $food=(int)$this->dbValue('SELECT id FROM kolhoz_korm ORDER BY id LIMIT 1');
        self::assertGreaterThan(0, $food);
        $this->setUser('t_mid', ['level'=>30, 'soiler_f'=>0, 'last_soil_f'=>$food, 'gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
        $this->get('?f_myfarm', false);
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log === false) self::markTestSkipped('PHP_TEST_ERROR_LOG не задан');
        self::assertFileExists($log);
        clearstatcache(true, $log);
        $offset=filesize($log);
        foreach (['soil_all', 'soil=1&select='.$food] as $action) {
            $this->get('?f_myfarm&'.$action.'&t='.$this->csrfToken(), false);
        }
        $tail=file_get_contents($log, false, null, $offset);
        self::assertIsString($tail);
        self::assertDoesNotMatchRegularExpression('~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~', $tail);
    }
}
