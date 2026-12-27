<?php

use PHPUnit\Framework\Attributes\DataProvider;

final class RouteOrderTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0, 'trofim' => 0, 'workman' => 0]);
        $this->loginAs('t_mid');
    }

    public static function pages(): array
    {
        return [
            ['?myfarm', 'Грядки'], ['?warehouse', 'Амбар'], ['?rating', 'Фермеры'],
            ['?forum', 'Форум'], ['?center', 'Город'], ['?jurnal', 'Журнал'],
            ['?help=trees', 'Справочник деревьев'], ['?help=recipes', 'Книга рецептов'],
            ['?f_myfarm', 'Пруды'], ['?lottery', 'Лотерея'], ['?buy_plant', 'Магазин овощей'],
            ['?search', 'Поиск игроков'], ['?collectives', 'Колхозы'], ['?rules', 'Правила'],
            ['?settings', 'Настройки'], ['?friends', 'Друзья в игре'], ['?blacklist', 'Чёрный список'],
        ];
    }

    #[DataProvider('pages')]
    public function testSinglePage(string $path, string $heading): void
    {
        $response = $this->get($path, false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString($heading, $response['body']);
    }

    public static function priorities(): array
    {
        return [
            ['?jurnal&forum', 'Журнал', '<h1>Форум</h1>'],
            ['?jurnal&admin_mod', 'Журнал', 'Доступ запрещён'],
            ['?elysium&forum', 'Элизиум', '<h1>Форум</h1>'],
            ['?shop&forum', '<h2>Садовники</h2>', '<h1>Форум</h1>'],
            ['?myfarm&warehouse', 'Грядки', '<h1>Амбар</h1>'],
            ['?warehouse&forum', 'Амбар', '<h1>Форум</h1>'],
            ['?rating&forum', 'Фермеры', '<h1>Форум</h1>'],
            ['?help=trees&forum', 'Справочник деревьев', '<h1>Форум</h1>'],
            ['?help=recipes&forum', 'Форум', 'Книга рецептов'],
        ];
    }

    #[DataProvider('priorities')]
    public function testEarlierRouteStopsLaterOne(string $path, string $winner, string $loser): void
    {
        $response = $this->get($path, false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString($winner, $response['body']);
        self::assertStringNotContainsString($loser, $response['body']);
    }

    public function testMissingProfileFallsThroughToNextValidRoute(): void
    {
        $response = $this->get('?user=999999&uf=2', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString("<h1><a href='?user=2'>t_novice</a> / Грядки</h1>", $response['body']);
    }

    public function testCollectiveSuppressesStandaloneRatingRoute(): void
    {
        $name = (string)$this->dbValue('SELECT name FROM kolhoz_collective WHERE id = 1');
        $response = $this->get('?rating&collective=1', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString($name, $response['body']);
        self::assertStringNotContainsString('<h1>Фермеры</h1>', $response['body']);
    }

    public function testValidEarlierProfileBeatsNextProfile(): void
    {
        $response = $this->get('?user=3&uf=2', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('t_mid', $response['body']);
        self::assertStringNotContainsString("<h1><a href='?user=2'>t_novice</a> / Грядки</h1>", $response['body']);
    }

    public function testProfileTargetLevelGuardFallsThrough(): void
    {
        $this->setUser('t_novice', ['level' => 9]);
        $response = $this->get('?upf=2&forum', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('<h1>Форум</h1>', $response['body']);
        $this->setUser('t_novice', ['level' => 10]);
        $response = $this->get('?upf=2&forum', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString("<h1><a href='?user=2'>t_novice</a> / Загоны</h1>", $response['body']);
    }

    public function testLegacyArenaIsSelectedBelowLevel25(): void
    {
        $this->setUser('t_mid', ['level' => 24, 'rating' => 0]);
        $response = $this->get('?arena&forum', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Арена пока недоступна', $response['body']);
        self::assertStringNotContainsString('<h1>Форум</h1>', $response['body']);
    }

    public function testEmptySingleRouteKeepsFarmFallback(): void
    {
        $response = $this->get('?mailing', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('<h1>Грядки</h1>', $response['body']);
    }

    public function testEmptyEarlierRouteDoesNotRunLaterPage(): void
    {
        $response = $this->get('?mailing&buy_plant2', false);
        self::assertSame(200, $response['code']);
        self::assertStringNotContainsString('<h1>Книга рецептов</h1>', $response['body']);
    }

    public function testEmptyRouteDoesNotRunFarmActionInFallback(): void
    {
        $before = self::db()->query('SELECT id,id_plant,time FROM kolhoz_ground WHERE id_user = 3 ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        $response = $this->get('?mailing&harvest_all', false);
        self::assertSame(200, $response['code']);
        self::assertSame($before, self::db()->query('SELECT id,id_plant,time FROM kolhoz_ground WHERE id_user = 3 ORDER BY id')->fetch_all(MYSQLI_ASSOC));
    }

    public function testWorkerSubviewWinsOverForum(): void
    {
        $response = $this->get('?workman&id=1&forum', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Работница Марфа', $response['body']);
        self::assertStringNotContainsString('<h1>Форум</h1>', $response['body']);
    }

    public function testUnknownShopValueDoesNotHideForum(): void
    {
        $response = $this->get('?shop=unknown&forum', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('<h1>Форум</h1>', $response['body']);
    }

    public function testEarlyAdminGatePrecedesForum(): void
    {
        foreach (['?admin_mod&forum', '?mail_al&forum'] as $path) {
            $response = $this->get($path, false);
            self::assertSame(403, $response['code']);
            self::assertStringNotContainsString('<h1>Форум</h1>', $response['body']);
        }
    }

    public function testAnnouncementPrecedesAdminGuard(): void
    {
        $response = $this->get('?obyv&admin=plants', false);
        self::assertSame(200, $response['code']);
        self::assertStringNotContainsString('Доступ запрещён', $response['body']);
    }
}
