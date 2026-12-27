<?php
require_once __DIR__.'/../Support/FieldSoilLinks.php';
// SEC-05.04: ссылки-действия грядок (?myfarm, ?f_myfarm) требуют токен CSRF.
// Играем за t_novice (id 2): две вскопанные грядки без растений (id 1, 2), нет садовника. Растения в справочнике начинаются с id 5.

final class CsrfGetFarmTest extends HttpTestCase
{
    use FieldSoilLinks;
    private function t(): string
    {
        $this->get('?myfarm'); // страница с ссылками-действиями отдаёт токен сессии
        return $this->csrfToken();
    }

    private function seatAction(int $id): string
    {
        $page=$this->get('?myfarm&seat='.$id)['body'];
        preg_match("~href=['\"](\\?myfarm&seat=".$id."&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link); return $link[1];
    }

    private function ground(int $id): array
    {
        return self::db()->query("SELECT * FROM `kolhoz_ground` WHERE `id` = $id")->fetch_assoc();
    }

    private function grounds(): int
    {
        return (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_ground` WHERE `id_user` = 2');
    }

    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
    }

    public function testSeatWithoutTokenIsRejected(): void
    {
        $money = (int)$this->user('t_novice')['money'];
        $r = $this->get('?myfarm&seat=1&select=5', false);
        $this->assertSame(403, $r['code']);
        $this->assertSame('0', $this->ground(1)['id_plant']);
        $this->assertSame($money, (int)$this->user('t_novice')['money']);
    }

    public function testSeatWithTokenWorks(): void
    {
        $r = $this->get($this->seatAction(1));
        $this->assertSame(200, $r['code']);
        $this->assertSame('5', $this->ground(1)['id_plant']);
    }

    public function testSeatRejectsInsufficientMoneyAndKeepsPreviousRating(): void
    {
        $token = $this->t();
        self::db()->query('UPDATE `kolhoz_plant` SET `cena` = 1000000000 WHERE `id` = 5');
        $this->setUser('t_novice', ['money' => 0, 'rating' => 123]);
        $this->get($this->seatAction(1));
        $this->assertSame('0', $this->ground(1)['id_plant']);
        $this->assertSame('123', (string)$this->user('t_novice')['rating']);
    }

    public function testTwoSeatsAccumulateRating(): void
    {
        $this->setUser('t_novice', ['rating' => 100]);
        $token = $this->t();
        $this->get($this->seatAction(1));
        $first = (float)$this->user('t_novice')['rating'];
        $this->get($this->seatAction(2));
        $this->assertSame('5', $this->ground(2)['id_plant']);
        $this->assertEqualsWithDelta(100 + 2 * ($first - 100), (float)$this->user('t_novice')['rating'], 0.001);
    }

    public function testBulkSeatRejectsInsufficientMoney(): void
    {
        self::db()->query('UPDATE `kolhoz_plant` SET `cena` = 10 WHERE `id` = 5');
        $this->setUser('t_novice', ['seeder' => 1, 'last_plant' => 5, 'money' => 0]);
        $page = $this->get('?myfarm')['body'];
        preg_match("~href=['\"](\\?myfarm&seat_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~", $page, $matches);
        $this->assertNotEmpty($matches);
        $this->get($matches[1]);
        $this->assertSame('0', $this->ground(1)['id_plant']);
        $this->assertSame('0', $this->ground(2)['id_plant']);
    }

    public function testSoilRejectsInsufficientMoney(): void
    {
        self::db()->query('UPDATE `kolhoz_soil` SET `cena` = 10 WHERE `id` = 1');
        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = 5, `time_soil` = 0, `time` = 2000000000 WHERE `id` = 1");
        $this->setUser('t_novice', ['money' => 0]);
        $this->get($this->fieldSoilLink(false,'soil=1',1));
        $this->assertSame('0', $this->ground(1)['soil']);
    }

    public function testSeatWithWrongTokenIsRejected(): void
    {
        $r = $this->get('?myfarm&seat=1&select=5&t=' . str_repeat('0', 64), false);
        $this->assertSame(403, $r['code']);
        $this->assertSame('0', $this->ground(1)['id_plant']);
    }

    public function testCultivatorNeedsToken(): void
    {
        self::db()->query("UPDATE `kolhoz_ground` SET `cultivator` = '0' WHERE `id` = 2");
        $this->assertSame(403, $this->get('?myfarm&cultivator=2', false)['code']);
        $this->assertSame('0', $this->ground(2)['cultivator']);
        $page=$this->get('?myfarm')['body'];
        preg_match("~href=['\"](\\?myfarm&cultivator=2&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$matches);
        $this->assertNotEmpty($matches);
        $this->get($matches[1]);
        $this->assertSame('1', $this->ground(2)['cultivator']);
    }

    public function testBulkCultivatorAccumulatesRating(): void
    {
        $token = $this->t();
        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = '0', `cultivator` = '0', `time` = 0 WHERE `id` IN (1, 2)");
        $this->setUser('t_novice', ['rating' => 123, 'cultivator' => 1]);
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\?myfarm&cultivator_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame('1', $this->ground(1)['cultivator']);
        $this->assertSame('1', $this->ground(2)['cultivator']);
        $this->assertGreaterThan(123.3, (float)$this->user('t_novice')['rating']);
    }

    public function testBulkWaterAccumulatesRating(): void
    {
        $token = $this->t();
        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = 5, `soil` = 1, `time_soil` = 2000000000, `time` = 2000000000, `time_water` = 0 WHERE `id` IN (1, 2)");
        $this->setUser('t_novice', ['rating' => 123, 'irregate' => 1]);
        $page=$this->get('?myfarm',false)['body'];
        preg_match("~href=['\"](\?myfarm&water_all&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertGreaterThan(0, (int)$this->ground(1)['time_water']);
        $this->assertGreaterThan(0, (int)$this->ground(2)['time_water']);
        $this->assertGreaterThanOrEqual(124, (float)$this->user('t_novice')['rating']);
    }

    public function testNewGroundNeedsToken(): void
    {
        $before = $this->grounds();
        $this->assertSame(403, $this->get('?myfarm&new_ground&ok', false)['code']);
        $this->assertSame($before, $this->grounds());

        $page=$this->get('?myfarm&new_ground')['body'];
        preg_match('~href="(\?myfarm&new_ground&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame($before + 1, $this->grounds());
    }

    public function testNewGroundSpendsRubiesAndRejectsInsufficientBalance(): void
    {
        self::db()->query("INSERT INTO `kolhoz_ground` (`id_user`) VALUES (2), (2)");
        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = '10' WHERE `id` = 2");
        $before = $this->grounds();
        $page=$this->get('?myfarm&new_ground')['body'];
        preg_match('~href="(\?myfarm&new_ground&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame($before + 1, $this->grounds());
        $this->assertSame('0', (string)$this->user('t_novice')['rubies']);

        self::db()->query("UPDATE `kolhoz_user` SET `rubies` = '0' WHERE `id` = 2");
        $page=$this->get('?myfarm&new_ground')['body'];
        preg_match('~href="(\?myfarm&new_ground&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame($before + 1, $this->grounds());
        $this->assertSame('0', (string)$this->user('t_novice')['rubies']);
    }

    public function testNewGroundConfirmPageHasTokenInYesLink(): void
    {
        $r = $this->get('?myfarm&new_ground');
        $this->assertMatchesRegularExpression('/\?myfarm&new_ground&ok&t=[0-9a-f]{64}&once=[0-9a-f]{64}"/', $r['body']);
    }

    public function testCleanGroundsNeedsToken(): void
    {
        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = 5 WHERE `id` = 1");
        $this->assertSame(403, $this->get('?myfarm&clean_grounds&ok', false)['code']);
        $this->assertSame('5', $this->ground(1)['id_plant']);
        $page=$this->get('?myfarm&clean_grounds')['body'];
        preg_match('~href="(\?myfarm&clean_grounds&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame('0', $this->ground(1)['id_plant']);
    }

    public function testPaidCleaningSpendsRubiesAndRejectsInsufficientBalance(): void
    {
        self::db()->query("UPDATE `kolhoz_user` SET `time_cp` = 2000000000, `count_cp` = 2, `rubies` = '20' WHERE `id` = 2");
        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = 5 WHERE `id` = 1");
        $page=$this->get('?myfarm&clean_grounds')['body'];
        preg_match('~href="(\?myfarm&clean_grounds&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame('0', $this->ground(1)['id_plant']);
        $this->assertSame('0', (string)$this->user('t_novice')['rubies']);

        self::db()->query("UPDATE `kolhoz_ground` SET `id_plant` = 5 WHERE `id` = 1");
        $page=$this->get('?myfarm&clean_grounds')['body'];
        preg_match('~href="(\?myfarm&clean_grounds&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})"~',$page,$link);
        $this->assertNotEmpty($link);
        $this->get($link[1]);
        $this->assertSame('5', $this->ground(1)['id_plant']);
        $this->assertSame('0', (string)$this->user('t_novice')['rubies']);
    }

    public function testChangePlantAndSoilSelectNeedToken(): void
    {
        $this->assertSame(403, $this->get('?myfarm&change_plant&select=5', false)['code']);
        $this->assertSame('0', (string)$this->user('t_novice')['last_plant']);
        $page=$this->get('?myfarm&change_plant',false)['body'];
        preg_match("~href=['\"](\\?myfarm&change_plant&select=5&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$page,$match);
        self::assertNotEmpty($match);
        $this->get($match[1]);
        $this->assertSame('5', (string)$this->user('t_novice')['last_plant']);

        $this->assertSame(403, $this->get('?myfarm&change_soil&select=1', false)['code']);
        $this->assertSame('0', (string)$this->user('t_novice')['last_soil']);
        $this->get($this->fieldSoilLink(false,'change_soil',1));
        $this->assertSame('1', (string)$this->user('t_novice')['last_soil']);
    }

    public function testFoldToggleNeedsToken(): void
    {
        $this->assertSame(403, $this->get('?myfarm=sv', false)['code']);
        $this->assertSame('0', (string)$this->user('t_novice')['sv']);
        $this->get('?myfarm=sv&t=' . $this->t());
        $this->assertSame('1', (string)$this->user('t_novice')['sv']);
    }

    public function testFarmLinksCarryToken(): void
    {
        $this->setUser('t_novice', ['last_plant' => 5]);
        $body = $this->get('?myfarm')['body'];
        $this->assertMatchesRegularExpression('/\?myfarm&seat=1&select=5&t=[0-9a-f]{64}/', $body, 'ссылка «Посадить» без токена');
        $this->assertMatchesRegularExpression('/\?myfarm=sv&t=[0-9a-f]{64}/', $body);
        // навигационные ссылки без токена
        $this->assertMatchesRegularExpression('/\?myfarm&seat=1\'/', $body);
    }

    public function testPondFarmNewGroundNeedsToken(): void
    {
        $this->setUser('t_novice', ['level' => 30]);
        $count = fn() => (int)$this->dbValue('SELECT COUNT(*) FROM `kolhoz_ground_f` WHERE `id_user` = 2');
        $this->get('?f_myfarm');
        $before = $count();
        $this->assertSame(403, $this->get('?f_myfarm&new_ground&ok', false)['code']);
        $this->assertSame($before, $count());
        $r = $this->get('?f_myfarm');
        $this->assertMatchesRegularExpression('/\?f_myfarm=sv&t=[0-9a-f]{64}/', $r['body']);
        $confirm=$this->get('?f_myfarm&new_ground');
        $this->assertMatchesRegularExpression('/&once=([a-f0-9]{64})/', $confirm['body']);
        preg_match('/&once=([a-f0-9]{64})/', $confirm['body'], $match);
        $this->get('?f_myfarm&new_ground&ok&t=' . $this->csrfToken() . '&once=' . $match[1]);
        $this->assertSame($before + 1, $count());
    }
}
