<?php

final class IntegerResourceSchemaTest extends HttpTestCase
{
    public function testHouseUpgradeConsumesWholeResources(): void
    {
        $this->setUser('t_mid', ['level' => '45', 'house' => '0', 'nail' => '50', 'board' => '100']);
        $this->loginAs('t_mid');
        $this->get('?house&level=ok&t=' . $this->csrfToken());
        $user = $this->user('t_mid');
        self::assertSame('1', (string)$user['house']);
        self::assertSame('0', (string)$user['nail']);
        self::assertSame('0', (string)$user['board']);
    }
}
