<?php

final class SettingsTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
    }

    private function settingsPost(array $extra = []): array
    {
        return $this->post('?settings', array_merge([
            'mdp' => $this->csrfToken(), 'oldpassword' => '', 'password' => '', 'password2' => '', 'pol' => '1',
        ], $extra));
    }

    public function testNavigationAndMissingFieldsKeepSettings(): void
    {
        $this->setUser('t_novice', ['pol' => 1, 'panel' => 1, 'panelverh' => 1, 'polosa' => 1, 'email' => '']);
        $this->assertSame(200, $this->get('?settings')['code']);
        $this->assertSame(200, $this->settingsPost()['code']);
        $user = $this->user('t_novice');
        foreach (['pol', 'panel', 'panelverh', 'polosa'] as $field) $this->assertSame('1', $user[$field], $field);
    }

    public function testExplicitTopPanelZeroDoesNotChangePanel(): void
    {
        $this->setUser('t_novice', ['panel' => 1, 'panelverh' => 1]);
        $this->settingsPost(['panel' => '1', 'panelverh' => '0']);
        $user = $this->user('t_novice');
        $this->assertSame('1', $user['panel']);
        $this->assertSame('0', $user['panelverh']);
    }

    public function testMissingTokenFieldAndNullEmailAreSafe(): void
    {
        $this->setUser('t_novice', ['pol' => 1]);
        self::db()->query('UPDATE kolhoz_user SET email = NULL WHERE id = 2');
        $this->assertSame(200, $this->get('?settings')['code']);
        $this->post('?settings', ['oldpassword' => '', 'password' => '', 'password2' => '', 'pol' => '0']);
        $this->assertSame('1', $this->user('t_novice')['pol']);
    }
}
