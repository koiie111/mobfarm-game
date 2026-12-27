<?php
require_once __DIR__.'/../Support/ManualFoodLinks.php';
// ECO-03.06.02.03: продажи, сбор дохода и опыт удобрения сада.

final class TreeEconomyTest extends HttpTestCase
{
    use ManualFoodLinks;

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['level' => 99, 'money' => 10000000, 'gardener' => 0, 'workman' => 0]);
    }

    public function testSellingMixedTreesPaysForEveryTreeAndCannotRepeat(): void
    {
        $trees = self::db()->query('SELECT id, cena FROM kolhoz_tree ORDER BY id LIMIT 2')->fetch_all(MYSQLI_ASSOC);
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = 0 WHERE id_user = 3');
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = ? WHERE id = 2', [$trees[0]['id']]);
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = ? WHERE id = 3', [$trees[1]['id']]);
        $expected = 10000000 + (int)(($trees[0]['cena'] + $trees[1]['cena']) / 2);
        $page=$this->decodedLinks($this->get('?mytreefarm&sell_all_t',false)['body']);
        preg_match("~href=['\"](\\?mytreefarm&sell_all_t&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        $this->assertSame($expected, (int)$this->user('t_mid')['money']);
        $this->assertSame(0, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_treeground WHERE id_user = 3 AND id_pet != 0'));
        $this->get($match[1],false);
        $this->assertSame($expected, (int)$this->user('t_mid')['money']);
    }

    public function testTreeConveyorCollectsOnlyCompleteIncomeOnce(): void
    {
        $this->setUser('t_mid', ['conveyor' => 0, 'conveyor2' => 1]);
        $now = time();
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = 1, time = ?, time_money2 = 10800, last_rf = ? WHERE id_user = 3', [$now + 3600, $now]);
        $this->dbExec('UPDATE kolhoz_treeground SET time_money2 = 14400 WHERE id = 1');
        // Конвейер сада первого уровня увеличивает доход на 20%.
        $income = (int)$this->dbValue('SELECT money FROM kolhoz_tree WHERE id = 1') * 1.2;
        $path = $this->incomeLink('money_all');
        $this->get($path);
        $this->assertEqualsWithDelta(10000000 + $income, (float)$this->user('t_mid')['money'], 0.000001);
        $this->assertGreaterThanOrEqual(10800, (int)$this->dbValue('SELECT time_money2 FROM kolhoz_treeground WHERE id = 2'));
        $this->get($path, false);
        $this->assertEqualsWithDelta(10000000 + $income, (float)$this->user('t_mid')['money'], 0.000001);
    }

    public function testWindmillMultipliesSingleAndMassIncomeOnlyWhileActive(): void
    {
        $this->setUser('t_mid', ['conveyor2' => 1, 'vetriak_time' => time() + 3600]);
        $now = time();
        $income = (float)$this->dbValue('SELECT money FROM kolhoz_tree WHERE id = 1') * 1.2;
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = 1, time = ?, time_money2 = 0, last_rf = ? WHERE id_user = 3', [$now + 3600, $now]);
        $this->dbExec('UPDATE kolhoz_treeground SET time_money2 = 14400 WHERE id = 1');
        $path = $this->incomeLink('money=1');
        $this->get($path);
        $this->assertEqualsWithDelta(10000000 + 4 * $income, (float)$this->user('t_mid')['money'], 0.000001);
        $this->get($path, false);
        $this->assertEqualsWithDelta(10000000 + 4 * $income, (float)$this->user('t_mid')['money'], 0.000001);
        $this->dbExec('UPDATE kolhoz_treeground SET time_money2 = 14400 WHERE id = 1');
        $this->get($this->incomeLink('money_all'));
        $this->assertEqualsWithDelta(10000000 + 8 * $income, (float)$this->user('t_mid')['money'], 0.000001);
        $this->setUser('t_mid', ['vetriak_time' => time() - 1]);
        $this->dbExec('UPDATE kolhoz_treeground SET time_money2 = 14400 WHERE id = 1');
        $this->get($this->incomeLink('money_all'));
        $this->assertEqualsWithDelta(10000000 + 9 * $income, (float)$this->user('t_mid')['money'], 0.000001);
    }

    public function testTreeFoodPreservesLargeExactExperience(): void
    {
        $now=time();
        $this->setUser('t_mid', ['rating'=>0, 'fooder2'=>1, 'expdouble'=>date('D',$now+86400), 'time_drakon'=>0, 'scarecrow_time'=>0, 'vetriak_time'=>0, 'time_shmel'=>0]);
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('UPDATE kolhoz_tree SET rating=? WHERE id=1', ['9007199254740993']);
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet=1, level=1, time=?, last_rf=? WHERE id=1 AND id_user=3', [$now-1,$now]);
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user,id_plant,count) VALUES (3,1,3)');
        $stock=(int)$this->dbValue('SELECT id FROM kolhoz_warehouse WHERE id_user=3 LIMIT 1');
        $this->get($this->foodLink('mytreefarm',1,$stock));
        self::assertSame('9907919180215092.3', test_amount($this->user('t_mid')['rating']));
    }

    public function testFertilizingAllAccumulatesExperienceForEachUsedPortion(): void
    {
        $this->get('?mytreefarm');
        $this->setUser('t_mid', ['fooder2' => 1]);
        $now = time();
        $this->dbExec('UPDATE kolhoz_treeground SET id_pet = 1, level = 1, time = ?, last_rf = ? WHERE id_user = 3', [$now, $now]);
        $this->dbExec('DELETE FROM kolhoz_warehouse WHERE id_user = 3');
        $this->dbExec('INSERT INTO kolhoz_warehouse (id_user, id_plant, count) VALUES (3, 1, 6)');
        $before = (float)$this->user('t_mid')['rating'];
        $path = $this->foodLink('mytreefarm');
        $this->get($path);
        $after = (float)$this->user('t_mid')['rating'];
        $this->assertGreaterThan($before, $after);
        $this->assertSame(0, (int)$this->dbValue('SELECT SUM(count) FROM kolhoz_warehouse WHERE id_user = 3'));
        $this->assertSame(2, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_treeground WHERE id_user = 3 AND time > ?', [$now]));
        $this->get($path);
        $this->assertSame($after, (float)$this->user('t_mid')['rating']);
    }
    private function incomeLink(string $action): string
    {
        $page = $this->decodedLinks($this->get('?mytreefarm', false)['body']);
        $pattern = "~href=['\"](\\?mytreefarm&" . preg_quote($action, '~') . "&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~";
        self::assertSame(1, preg_match($pattern, $page, $match));
        return $match[1];
    }
}
