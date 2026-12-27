<?php
require_once __DIR__ . '/HttpTestCase.php';

final class ProfileCollectiveContextTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid', ['gardener' => 0, 'garden_time' => 0]);
    }

    public function testMissingCollectiveKeepsProfileAndDoesNotOfferInvite(): void
    {
        $this->loginAs('t_mid');
        self::db()->query('UPDATE kolhoz_collective_user SET id_collective = 999999 WHERE id_user = 4');
        $page = $this->get('?user=4');
        self::assertSame(200, $page['code']);
        self::assertStringNotContainsString('user=4&inct', $page['body']);
        self::assertStringNotContainsString('user=4&status_ct', $page['body']);
        self::assertSame(1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_collective_user WHERE id_user = 4'));
    }

    public function testMissingMembershipKeepsProfileAndAllowsInvite(): void
    {
        $this->loginAs('t_mid');
        self::db()->query('DELETE FROM kolhoz_collective_user WHERE id_user = 4');
        $page = $this->get('?user=4');
        self::assertSame(200, $page['code']);
        self::assertStringContainsString('user=4&inct', $page['body']);
        self::assertStringNotContainsString('user=4&status_ct', $page['body']);
    }
}
