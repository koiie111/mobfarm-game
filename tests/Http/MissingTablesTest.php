<?php

final class MissingTablesTest extends HttpTestCase
{
    public function testProfileDoesNotQueryMissingSystemOrUserTables(): void
    {
        $this->loginAs('t_mid');
        $queries = (new QueryCounter())->capture(fn() => $this->get('?user=4'));
        self::assertNotEmpty($queries);
        foreach ($queries as $sql) {
            self::assertDoesNotMatchRegularExpression('/\\b(?:FROM|JOIN)\\s+`?(?:kolhoz_system|user)`?(?:\\s|$)/i', $sql);
        }
        self::assertStringContainsString('t_rich', $this->last['body']);
    }

    public function testProfileAndAchievementsUseTheSelectedPlayer(): void
    {
        $this->loginAs('t_mid');
        $profile = $this->get('?user=4');
        self::assertStringContainsString('<h1>t_rich,', $profile['body']);
        $achievements = $this->get('?dostig=3');
        self::assertStringContainsString("<a href='?user=3'>t_mid</a> / Достижения", $achievements['body']);
    }

    public function testElysiumTransferPagesDoNotQueryTheMissingUserTable(): void
    {
        $this->setUser('t_mid', ['elysium_open' => '1', 'level' => '120']);
        $this->loginAs('t_mid');
        foreach (['perevod2', 'perevod3', 'perevod4'] as $route) {
            $queries = (new QueryCounter())->capture(fn() => $this->get("?$route=4"));
            self::assertNotEmpty($queries);
            foreach ($queries as $sql) {
                self::assertDoesNotMatchRegularExpression('/\\b(?:FROM|JOIN)\\s+`?user`?(?:\\s|$)/i', $sql);
            }
        }
    }

    public function testFarmAndPetfarmUseTheSelectedPlayer(): void
    {
        $this->loginAs('t_mid');
        foreach (['uf' => 'Грядки', 'upf' => 'Загоны'] as $route => $title) {
            $response = $this->get("?$route=4");
            self::assertStringContainsString("<a href='?user=4'>t_rich</a> / $title", $response['body']);
        }
    }

    public function testCommunicationUsesTheSelectedPlayer(): void
    {
        $this->loginAs('t_mid');
        $response = $this->get('?communication=4');
        self::assertStringContainsString("<a href='?user=4'>t_rich</a> / Общение", $response['body']);
    }
    public function testEarlierPageDoesNotContinueIntoASecondProfileModule(): void
    {
        $this->loginAs('t_mid');
        foreach (['user=4','dostig=3','uf=4','upf=4','communication=4'] as $target) {
            $response = $this->get('?vin_info&'.$target);
            self::assertStringContainsString('В разработке', $response['body']);
            self::assertStringNotContainsString('<h1>t_rich,', $response['body']);
            foreach (['Грядки','Загоны','Общение'] as $title) {
                self::assertStringNotContainsString("<a href='?user=4'>t_rich</a> / $title", $response['body']);
            }
            self::assertStringNotContainsString("<a href='?user=3'>t_mid</a> / Достижения", $response['body']);
        }
    }
}
