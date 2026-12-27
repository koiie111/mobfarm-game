<?php

final class CommonFormattingHttpTest extends HttpTestCase
{
    public function testAnnouncementWithDeletedAuthorKeepsMarkupWithoutHelperWarnings(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec("INSERT INTO obyv (name, opis, id_user, ssylka, dostup) VALUES ('Новость', '[b]Текст[/b]', '999999', '', '1')");
        $this->dbExec('UPDATE kolhoz_user SET read_obyv = 0 WHERE id = 2');
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log !== false) {
            $this->assertFileExists($log);
            clearstatcache(true, $log);
            $offset=filesize($log);
        }
        $response=$this->get('?settings', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringContainsString('<b>Текст</b>', $response['body']);
        $this->assertStringContainsString('Удалённый игрок', $response['body']);
        if ($log !== false) {
            $tail=file_get_contents($log, false, null, $offset);
            $this->assertNotFalse($tail);
            $this->assertDoesNotMatchRegularExpression('/PHP (?:Warning|Deprecated|Notice):\s*(?:Trying to access array offset|htmlspecialchars\(\): Passing null|Array to string conversion).* in \/var\/www\/html\/inc\/functions\.php on line /', $tail);
        }
    }
}
