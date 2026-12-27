<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatSeedTest extends TestCase
{
    private function play(string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/cat/seed.php').' '.escapeshellarg($mode);
        exec($cmd,$out,$status);
        self::assertSame(0,$status);
        $row=json_decode(implode("\n",$out),true,512,JSON_THROW_ON_ERROR);
        foreach (['money','rating'] as $column) $row[$column]=test_amount($row[$column]);
        return $row;
    }

    public static function timers(): array
    {
        $names=['time_shmel','time_yastreb','time_drakon','scarecrow_time','vetriak_time','hydropinics_time'];
        return array_combine($names,array_map(static fn($v)=>[$v],$names));
    }

    #[DataProvider('timers')]
    public function testRealSchemaTimerPrizeExtendsOnlyItsOwnTimer(string $target): void
    {
        $row=$this->play($target);
        self::assertSame('900',$row['money']);
        self::assertSame('3000',$row['rating']);
        foreach (array_keys(self::timers()) as $name)
            self::assertSame($name===$target?2000003700:2000000100,(int)$row[$name],$name);
        self::assertSame($target==='hydropinics_time'?300:100,(int)$row['hydropinics_type']);
    }

    public static function flags(): array
    {
        return ['dragon'=>['drakon_act','12000'],'school'=>['school_act','6000'],
            'wind'=>['vtr_act','12000'],'scarecrow'=>['sc_act','6000'],'library'=>['lib_act','4500'],'double'=>['dexp','6000']];
    }

    #[DataProvider('flags')]
    public function testPresentFlagKeepsItsExistingEffect(string $flag,string $rating): void
    {
        self::assertSame($rating,$this->play($flag)['rating']);
    }
    public function testExpiredWindmillStartsAtCurrentTime(): void
    {
        self::assertSame(2000003600,(int)$this->play('vetriak_expired')['vetriak_time']);
    }

    public function testAbsentAndNullEffectsDoNotApplyBonus(): void
    {
        self::assertSame('3000',$this->play('none')['rating']);
        self::assertSame('3000',$this->play('null_flag')['rating']);
    }

}
