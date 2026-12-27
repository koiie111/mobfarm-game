<?php

final class PondEquipmentTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', [
            'level' => 40, 'money' => 10000, 'rubies' => 1000, 'rating' => 100,
            'seeder_f' => 0, 'cultivator_f' => 0, 'last_plant_f' => 1,
            'gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'trofim_time' => 0,
            'workman' => 0, 'workman_time' => 0,
        ]);
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_ground_f WHERE id_user = 3');
        $this->dbExec("INSERT INTO kolhoz_ground_f (id_user,id_plant,cultivator,time) VALUES (3,0,'0',0),(3,0,'0',0),(3,0,'0',0),(3,0,'0',0)");
    }

    private function action(string $pattern): string
    {
        $page=$this->get('?f_myfarm',false)['body'];
        self::assertSame(1,preg_match($pattern,$page,$match));
        return $match[1];
    }

    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    public function testPurchasedEquipmentShowsMatchingLevelsAndEnablesPondActions(bool $bonus): void
    {
        $this->setUser('t_mid', ['expdouble'=>test_bonus_day($bonus)]);
        foreach (['f_seeder' => 'seeder_f', 'f_cultivator' => 'cultivator_f'] as $shop => $column) {
            $page=$this->get('?shop='.$shop.'&level',false)['body'];
            preg_match("~href=['\"](\\?shop=".$shop."&level&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
            self::assertNotEmpty($match);
            self::assertSame(200, $this->get($match[1], false)['code']);
            self::assertSame(1, (int)$this->user('t_mid')[$column]);
            $page = $this->get('?shop='.$shop, false);
            self::assertStringContainsString('Текущий уровень:', $page['body']);
        }
        self::assertSame(850, (int)$this->user('t_mid')['rubies']);
        $profile = $this->get('?user=3&texnika', false);
        self::assertStringContainsString('?shop=f_seeder', $profile['body']);
        self::assertStringContainsString('?shop=f_cultivator', $profile['body']);
        $ponds = $this->get('?f_myfarm', false);
        self::assertStringContainsString('cultivator_all', $ponds['body']);
        $this->get($this->action("~href=['\"](\\?f_myfarm&cultivator_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~"), false);
        self::assertSame(4, (int)$this->dbValue("SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND cultivator='1'"));
        self::assertEquals(($bonus ? 109.6 : 104.8), (float)$this->user('t_mid')['rating']);
        $ponds = $this->get('?f_myfarm', false);
        self::assertSame(1, preg_match("~href=['\"](\\?f_myfarm&seat_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~", $ponds['body'], $match));
        self::assertSame(200, $this->get($match[1], false)['code']);
        self::assertSame(4, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user=3 AND id_plant=1'));
        self::assertSame(7152, (int)$this->user('t_mid')['money']); // 4 × floor(750 × 0.95)
    }

    public function testSinglePondUsesSameIncubatorDiscount(): void
    {
        $this->setUser('t_mid', ['seeder_f' => 1]);
        $this->dbExec("UPDATE kolhoz_ground_f SET cultivator='1' WHERE id_user=3");
        $id = (int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $this->get($this->action("~href=['\"](\\?f_myfarm&seat=".$id."&select=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~"), false);
        self::assertSame(1, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground_f WHERE id=?', [$id]));
        self::assertSame(9288, (int)$this->user('t_mid')['money']);
    }
    public function testDiscountedPriceIsEnoughForSinglePond(): void
    {
        $this->setUser('t_mid', ['seeder_f' => 1, 'money' => 712]);
        $this->dbExec("UPDATE kolhoz_ground_f SET cultivator='1' WHERE id_user=3");
        $id = (int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $this->get($this->action("~href=['\"](\\?f_myfarm&seat=".$id."&select=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~"), false);
        self::assertSame(1, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground_f WHERE id=?', [$id]));
        self::assertSame(0, (int)$this->user('t_mid')['money']);
    }

    public function testInsufficientDiscountedPriceDoesNotPlantOrSpend(): void
    {
        $this->setUser('t_mid', ['seeder_f' => 1, 'money' => 711]);
        $this->dbExec("UPDATE kolhoz_ground_f SET cultivator='1' WHERE id_user=3");
        $id = (int)$this->dbValue('SELECT MIN(id) FROM kolhoz_ground_f WHERE id_user=3');
        $this->get($this->action("~href=['\"](\\?f_myfarm&seat=".$id."&select=1&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~"), false);
        self::assertSame(0, (int)$this->dbValue('SELECT id_plant FROM kolhoz_ground_f WHERE id=?', [$id]));
        self::assertSame(711, (int)$this->user('t_mid')['money']);
    }

}
