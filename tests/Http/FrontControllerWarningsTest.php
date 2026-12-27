<?php

final class FrontControllerWarningsTest extends HttpTestCase
{
    public function testGuestAndCollectiveMailingHaveNoFrontControllerWarnings(): void
    {
        self::resetDb();
        $log=getenv('PHP_TEST_ERROR_LOG');
        if ($log !== false) {
            $this->assertFileExists($log);
            clearstatcache(true, $log);
            $offset=filesize($log);
        }
        $guest=$this->get('/', false);
        $this->assertSame(200, $guest['code']);
        $this->assertStringContainsString('Начать игру', $guest['body']);
        $this->loginAs('t_mid');
        $mailing=$this->get('?collective=1&mailing', false);
        $this->assertSame(200, $mailing['code']);
        $this->assertStringContainsString('Почтамт', $mailing['body']);
        if ($log !== false) {
            $tail=file_get_contents($log, false, null, $offset);
            $this->assertNotFalse($tail);
            $this->assertStringNotContainsString(' in /var/www/html/public/index.php on line ', $tail);
        }
    }
    public function testCollectiveMailingRemainsUnavailableToNonMembers(): void
    {
        self::resetDb();
        $this->loginAs('t_novice');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user = 2');
        $response=$this->get('?collective=1&mailing', false);
        $this->assertSame(200, $response['code']);
        $this->assertStringNotContainsString('Текст рассылки', $response['body']);
    }

}
