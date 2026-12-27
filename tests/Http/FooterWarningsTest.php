<?php

final class FooterWarningsTest extends HttpTestCase
{
    public function testMaximumLevelWithProgressBarStillShowsFooter(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $id = (int)$this->user('t_novice')['id'];
        $this->dbExec('UPDATE kolhoz_user SET level = 200, polosa = 1 WHERE id = ?', [$id]);
        $response = $this->get('?settings', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('Настройки', $response['body']);
        $this->assertStringContainsString('Вы вошли как', $response['body']);
    }
}
