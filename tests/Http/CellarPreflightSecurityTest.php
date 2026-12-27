<?php

declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;

final class CellarPreflightSecurityTest extends HttpTestCase
{
    private int $recipe;

    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['level'=>100,'rating'=>0,'last_plant2'=>0,'seeder2'=>1,'gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->recipe=(int)$this->dbValue('SELECT MIN(id) FROM kolhoz_plant2');
        self::assertGreaterThan(0,$this->recipe);
        $this->dbExec('DELETE FROM kolhoz_polka2 WHERE id_user=3');
        $this->dbExec("INSERT INTO kolhoz_polka2 (id_user,id_plant2,cultivator2) VALUES (3,0,'1')");
    }

    private function assertUnchanged(): void
    {
        self::assertSame(1,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_polka2 WHERE id_user=3'));
        self::assertSame(0,(int)$this->user('t_mid')['last_plant2']);
        self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim'));
    }

    public static function invalidCsrf(): array { return [[''],['&t=wrong']]; }

    #[DataProvider('invalidCsrf')]
    public function testRejectedRecipeChoiceDoesNotCreateShelves(string $csrf): void
    {
        self::assertSame(403,$this->get('?mycellar&seat_all2&select='.$this->recipe.$csrf,false)['code']);
        $this->assertUnchanged();
    }

    public function testMissingChoiceNonceDoesNotCreateShelves(): void
    {
        self::assertSame(409,$this->get('?mycellar&seat_all2&select='.$this->recipe.'&t='.$this->csrfToken(),false)['code']);
        $this->assertUnchanged();
    }

    #[DataProvider('invalidCsrf')]
    public function testGovernmentOrderRouteDoesNotInitializeCellar(string $csrf): void
    {
        // gos обрабатывается диспетчером как отдельная страница до mycellar.
        self::assertSame(200,$this->get('?mycellar&gos'.$csrf,false)['code']);
        $this->assertUnchanged();
    }
}
