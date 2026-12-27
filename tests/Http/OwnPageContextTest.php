<?php

final class OwnPageContextTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->setUser('t_rich', ['gardener'=>0, 'trofim'=>0, 'workman'=>0]);
        $this->loginAs('t_mid');
        $this->setUser('t_mid', ['flowerbed'=>2, 'conveyor'=>0, 'tehnika'=>2, 'mypet'=>1, 'nick_pet'=>'Мой <кот>']);
        $this->setUser('t_rich', ['flowerbed'=>0, 'conveyor'=>7, 'tehnika'=>7, 'mypet'=>2, 'nick_pet'=>'Чужой пёс']);
    }

    public function testDirectTechnicsUsesOnlyCurrentPlayer(): void
    {
        foreach (['?technics', '?technics&user=4'] as $path) {
            $r=$this->get($path, false);
            self::assertSame(200,$r['code']);
            self::assertStringContainsString("Техника <span class='nick'>t_mid</span>", $r['body']);
            self::assertStringContainsString('?shop=flowerbed', $r['body']);
            self::assertStringNotContainsString('?shop=conveyor', $r['body']);
        }
    }

    public function testDirectHousePetUsesOnlyCurrentPlayerAndEscapesName(): void
    {
        foreach (['?myhouse&mypet', '?myhouse&mypet&user=4'] as $path) {
            $r=$this->get($path, false);
            self::assertSame(200,$r['code']);
            self::assertStringContainsString('Мой &lt;кот&gt;', $r['body']);
            self::assertStringContainsString('images/mypet/1.png', $r['body']);
            self::assertStringNotContainsString('Чужой пёс', $r['body']);
            self::assertStringNotContainsString('images/mypet/2.png', $r['body']);
        }
    }

    public function testProfileEquipmentStillShowsViewedPlayer(): void
    {
        $r=$this->get('?user=4&texnika',false);
        self::assertSame(200,$r['code']);
        self::assertStringContainsString('?shop=conveyor', $r['body']);
        self::assertStringNotContainsString('?shop=flowerbed', $r['body']);
    }
    public function testEmptyPetAndNameAreDisplayedSafely(): void
    {
        $this->setUser('t_mid', ['mypet'=>0, 'nick_pet'=>'']);
        self::assertStringContainsString('На вашей ферме нет питомца!', $this->get('?myhouse&mypet', false)['body']);
        $this->setUser('t_mid', ['mypet'=>1, 'nick_pet'=>'']);
        $body=$this->get('?myhouse&mypet', false)['body'];
        self::assertStringContainsString('Имя питомца:', $body);
        self::assertStringContainsString(' - </font>', $body);
    }

}
