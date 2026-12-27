<?php

/**
 * PHP-02.07.02: остальные страницы шахты и арены без предупреждений PHP.
 *
 * Сценарии повторяют состояния, при которых раньше читались offset'ы
 * отсутствующих строк: нет растения госзаказа, нет боя, нет членства
 * в колхозе, зашедший игрок является противником, а не лидером.
 */
final class MineArenaWarningsTest extends HttpTestCase
{
    public function testArenaPagesWithoutGosPlantReportUnavailablePlant(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $offset = $this->logOffset();
        foreach (['?arena', '?add_boy', '?ArenaLinkBoy'] as $path) {
            $response = $this->get($path, false);
            self::assertSame(200, $response['code'], $path);
            self::assertStringContainsString('Растение для арены пока недоступно', $response['body'], $path);
            self::assertStringNotContainsString('или закончились', $response['body'], $path);
        }
        $this->assertNoPhpErrors($this->logTail($offset), 'арена при отсутствующем растении госзаказа');
    }

    public function testRestoredArenaRoutesStayAvailableWithoutGosPlant(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $offset = $this->logOffset();
        foreach (['?bbp', '?ArenaLinkHistory'] as $path) {
            self::assertSame(200, $this->get($path, false)['code'], $path);
        }
        $this->assertNoPhpErrors($this->logTail($offset), 'магазин и история арены');
    }

    public function testGoBoyWithoutBattleLeavesToArenaWithoutWarnings(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $offset = $this->logOffset();
        $response = $this->get('?go_boy', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('arena', $response['url']);
        self::assertStringNotContainsString('Жизни противника', $response['body']);
        $this->assertNoPhpErrors($this->logTail($offset), 'go_boy без боя');
    }

    public function testArenaOpponentSeesBattleWithoutWarnings(): void
    {
        self::resetDb();
        $this->seedBattle();
        $this->loginAs('t_rich');
        $offset = $this->logOffset();
        $response = $this->get('?go_boy', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Жизни противника', $response['body']);
        self::assertStringContainsString('t_mid', $response['body']);
        $this->assertNoPhpErrors($this->logTail($offset), 'go_boy от лица противника');
    }

    public function testArenaOpponentStrikeWithoutWarnings(): void
    {
        self::resetDb();
        $this->seedBattle();
        $this->loginAs('t_rich');
        $offset = $this->logOffset();
        $once = $this->renderedActionToken('?go_boy');
        $response = $this->post('?go_boy&udar', ['a_kuda' => 'golova', 'p_kuda' => 'body', 'once' => $once], false);
        self::assertLessThan(500, $response['code']);
        $this->assertNoPhpErrors($this->logTail($offset), 'удар противника');
    }

    public function testArenaLiderStrikeWithoutWarnings(): void
    {
        self::resetDb();
        $this->seedBattle();
        $this->loginAs('t_mid');
        $offset = $this->logOffset();
        $once = $this->renderedActionToken('?go_boy');
        $response = $this->post('?go_boy&udar', ['a_kuda' => 'nogi', 'p_kuda' => 'golova', 'once' => $once], false);
        self::assertLessThan(500, $response['code']);
        $this->assertNoPhpErrors($this->logTail($offset), 'удар лидера');
    }

    public function testMinePagesWithQuarryAndSlotsDoNotWarn(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->seedMine();
        $offset = $this->logOffset();
        foreach (['?mymine', '?mymine&reflesh=1', '?mymine&new_mine', '?mymine&clean_mine', '?mymine&change_mine'] as $path) {
            self::assertSame(200, $this->get($path, false)['code'], $path);
        }
        $this->assertNoPhpErrors($this->logTail($offset), 'шахта с данными');
    }

    public function testMinePageWithoutCollectiveHidesHelicopterWithoutWarnings(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $this->seedMine();
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 3');
        $offset = $this->logOffset();
        $response = $this->get('?mymine', false);
        self::assertSame(200, $response['code']);
        self::assertStringContainsString('Гранит', $response['body']);
        self::assertStringNotContainsString('heli4n', $response['body']);
        $this->assertNoPhpErrors($this->logTail($offset), 'шахта без колхоза');
    }

    /** Бой t_mid (лидер) против t_rich (противник) с нерастёкшим таймером. */
    private function seedBattle(): void
    {
        $abilities = ['arena1' => 5, 'arena2' => 10, 'arena3' => 3, 'arena4' => 2, 'arena5' => 1];
        $this->setUser('t_mid', $abilities);
        $this->setUser('t_rich', $abilities);
        $this->dbExec(
            'INSERT INTO `arena` (`lider`, `id_lider`, `oponent`, `status`, `min_lvl`, `max_lvl`, `timer`,'
            . ' `arena1`, `arena2`, `arena3`, `arena4`, `arena5`, `hp`)'
            . " VALUES ('t_mid', 3, 't_rich', 'off', 1, 40, ?, 5, 10, 3, 2, 1, 0)",
            [strval(time() + 3600)]
        );
        $this->dbExec(
            'INSERT INTO `tmp_arena` (`usr`, `oponent`, `time`, `losetime`, `step`, `protect`, `attack`, `id_user`)'
            . " VALUES ('t_mid', 't_rich', '0', '0', 'not', '', '', 3), ('t_rich', 't_mid', '0', '0', 'not', '', '', 4)"
        );
    }

    /** Справочник карьера и четыре слоты шахты игрока t_mid. */
    private function seedMine(): void
    {
        $this->dbExec(
            'INSERT INTO `kolhoz_quarry` (`id`, `name`, `cena`, `rating`, `count`, `time`, `money`, `time_soil2`, `level`, `image`)'
            . " VALUES (1, 'Гранит', 100, 10, 100, 600, 1000, 0, 1, 1)"
        );
        $this->dbExec(
            'INSERT INTO `kolhoz_mine` (`id`, `id_user`, `id_plant2`, `bomb`, `cultivator2`, `soil2`, `time`, `time_soil2`, `time_water2`)'
            . ' VALUES (1, 3, 1, 0, 0, 0, ?, 0, 0), (2, 3, 1, 0, 0, 0, 0, 0, 0),'
            . ' (3, 3, 0, 1, 0, 0, 0, 0, 0), (4, 3, 0, 0, 0, 0, 0, 0, 0)',
            [strval(time() + 3600)]
        );
    }

    /** Метка размера E_ALL-лога; 0, если лог не проброшен в контейнер тестов. */
    private function logOffset(): int
    {
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log === false || $log === '') return 0;
        clearstatcache(true, $log);
        return (int)filesize($log);
    }

    /** Хвост лога после метки; пустая строка, если лог тестам недоступен. */
    private function logTail(int $offset): string
    {
        $log = getenv('PHP_TEST_ERROR_LOG');
        if ($log === false || $log === '') return '';
        self::assertFileExists($log);
        clearstatcache(true, $log);
        $tail = file_get_contents($log, false, null, $offset);
        self::assertIsString($tail);
        return $tail;
    }

    private function assertNoPhpErrors(string $tail, string $what): void
    {
        self::assertDoesNotMatchRegularExpression(
            '~"kind"\s*:\s*"php_error"|(?:Warning|Notice|Deprecated):~',
            $tail,
            $what . ': PHP-предупреждение в E_ALL-логе'
        );
    }
}