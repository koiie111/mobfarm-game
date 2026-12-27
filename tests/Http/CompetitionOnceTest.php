<?php
final class CompetitionOnceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>99,'goscomp'=>0,'rubies'=>100,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
    }
    private function action(): string
    {
        $body=$this->decodedLinks($this->get('?comp&in&select=5',false)['body']);
        preg_match("~href=['\"](\\?comp&in&select=5&order=[0-9]+&ok&t=[a-f0-9]{64}&once=[a-f0-9]{64})['\"]~",$body,$match);
        self::assertNotEmpty($match);
        return $match[1];
    }
    public function testNormalEntry(): void
    {
        self::assertSame(200,$this->get($this->action(),false)['code']);
        self::assertSame(1,(int)$this->user('t_mid')['goscomp']);
        self::assertSame(5,(int)$this->user('t_mid')['goscomp_plant']);
        self::assertSame(80,(int)$this->user('t_mid')['rubies']);
    }
    public function testFailureAllowsRetry(): void
    {
        $path=$this->action();
        self::assertTrue(self::db()->query("CREATE TRIGGER eco06_competition_failure BEFORE UPDATE ON kolhoz_user FOR EACH ROW BEGIN IF NEW.goscomp<>OLD.goscomp THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test failure'; END IF; END"));
        try {
            self::assertSame(500,$this->get($path,false)['code']);
            self::assertSame(100,(int)$this->user('t_mid')['rubies']);
            self::assertSame(0,(int)$this->user('t_mid')['goscomp']);
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_competition_failure'); }
        self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame(1,(int)$this->user('t_mid')['goscomp']);
        self::assertSame(80,(int)$this->user('t_mid')['rubies']);
    }
}
