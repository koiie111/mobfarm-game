<?php
final class ManualWaterEconomyTest extends \PHPUnit\Framework\TestCase
{
    private function action(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' -d display_errors=0 -d log_errors=0 '.escapeshellarg(__DIR__.'/../Support/workers/manual_water.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status); $this->assertSame(0,$status); $row=json_decode(implode("\n",$out),true); $this->assertIsArray($row); return $row;
    }
    public function testWaterAndExperienceRollbackTogether(): void
    {
        foreach (['farm','cellar','pond'] as $kind) foreach ([false,true] as $all) {
            $mode=$kind.($all?'_all':'');
            $expected=$all ? ['1010','2',$kind==='farm'?'22':'20',$kind==='cellar'?'32':'30'] : ['1005','1','20','30'];
            $this->assertSame(['1000','0','20','30','0',false,'2'],$this->action($mode.'_missing'));
            $this->assertSame(['1000','0','20','30','0',true,'2'],$this->action($mode.'_scope'));
            $this->assertSame(array_merge($expected,['1',false,$kind==='farm'?'2':'4']),$this->action($mode));
            $this->assertSame(['1000','0','20','30','0',true,'2'],$this->action($mode.'_fail_ground'));
            $this->assertSame(['1000','0','20','30','0',true,'2'],$this->action($mode.'_fail_rating'));
        }
    }
    public function testRealHandlersRejectReplayAndAcceptFreshCycle(): void
    {
        foreach (['farm','cellar','pond'] as $kind) foreach ([false,true] as $all) {
            $expected=[$all?'1020':'1010',$all?'2':'1',$kind==='farm' && $all?'24':'20',$kind==='cellar' && $all?'34':'30','2',false,$kind==='farm'?'2':'4',409,true];
            $this->assertSame($expected,$this->action($kind.($all?'_all':'').'_cycle'));
        }
    }

}
