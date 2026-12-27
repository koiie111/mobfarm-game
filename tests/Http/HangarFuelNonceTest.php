<?php
require_once __DIR__ . '/HttpTestCase.php';

final class HangarFuelNonceTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb(); $this->setUser('t_mid',['gardener'=>0,'garden_time'=>0]);
        self::db()->query("INSERT INTO kolhoz_collective_heli SET id=1,id_collective=1,id_user=3,heli='1',gaz=100");
        $this->loginAs('t_mid');
    }
    private function fuelPath(): string
    {
        $page=$this->get('?collective=1&hangar&gaz=1')['body'];
        self::assertSame(1,preg_match('/hangar&gaz=1&ok&t=[a-f0-9]{64}&once=([a-f0-9]{64})/',$page,$match));
        return '?collective=1&hangar&gaz=1&ok&once='.$match[1].'&t='.$this->csrfToken();
    }
    private function state(): array
    {
        return [(string)$this->dbValue('SELECT money FROM kolhoz_collective WHERE id=1'),(int)$this->dbValue('SELECT gaz FROM kolhoz_collective_heli WHERE id=1')];
    }
    public function testReplayAfterFuelConsumptionAndNewConfirmation(): void
    {
        $path=$this->fuelPath(); $before=$this->state(); self::assertSame(200,$this->get($path,false)['code']);
        self::assertSame([(string)((int)$before[0]-150000),250],$this->state());
        self::db()->query('UPDATE kolhoz_collective_heli SET gaz=240 WHERE id=1'); $after=$this->state();
        self::assertSame(409,$this->get($path,false)['code']); self::assertSame($after,$this->state());
        $fresh=$this->fuelPath(); self::assertSame(200,$this->get($fresh,false)['code']);
        self::assertSame([(string)((int)$before[0]-160000),250],$this->state());
    }
    public function testMissingNonceAndMixedActions(): void
    {
        $before=$this->state(); self::assertSame(409,$this->get('?collective=1&hangar&gaz=1&ok&t='.$this->csrfToken(),false)['code']);
        $path=$this->fuelPath(); self::assertSame(400,$this->get($path.'&arend=1',false)['code']); self::assertSame($before,$this->state());
    }
    public function testConcurrentReplayRefuelsOnce(): void
    {
        $path=$this->fuelPath(); $before=$this->state(); $multi=curl_multi_init(); $handles=[];
        for ($i=0;$i<2;$i++) {
            $ch=curl_init(TEST_BASE.'/'.$path);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_TIMEOUT=>30]);
            curl_multi_add_handle($multi,$ch); $handles[]=$ch;
        }
        try {
            do { $status=curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,0.1); } while ($running && $status===CURLM_OK);
            $codes=[]; foreach ($handles as $ch) $codes[]=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
            sort($codes); self::assertSame([200,409],$codes);
            self::assertSame([(string)((int)$before[0]-150000),250],$this->state());
        } finally { foreach ($handles as $ch) { curl_multi_remove_handle($multi,$ch); unset($ch); } curl_multi_close($multi); }
    }

    public function testFuelUpdateFailureRollsBackMoneyAndClaim(): void
    {
        $path=$this->fuelPath(); parse_str((string)parse_url($path,PHP_URL_QUERY),$params); $before=$this->state();
        self::db()->query("CREATE TRIGGER eco06_fuel_fail BEFORE UPDATE ON kolhoz_collective_heli FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic failure'");
        try {
            $this->get($path,false); self::assertSame($before,$this->state());
            self::assertSame(0,(int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_action_claim WHERE token_hash=UNHEX(?)',[hash('sha256',$params['once'])]));
        } finally { self::db()->query('DROP TRIGGER IF EXISTS eco06_fuel_fail'); }
        self::assertSame(200,$this->get($path,false)['code']); self::assertSame(409,$this->get($path,false)['code']);
    }
    public function testRoleLossBeforeConfirmationDoesNotRefuel(): void
    {
        $path=$this->fuelPath(); self::db()->query("UPDATE kolhoz_collective_user SET status='7' WHERE id_user=3 AND id_collective=1");
        $before=$this->state(); $this->get($path,false); self::assertSame($before,$this->state());
    }
}
