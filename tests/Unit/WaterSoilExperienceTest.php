<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class WaterSoilExperienceTest extends TestCase
{
    public function testCombinationsApplyEachBonusOnceBeforeCalendar(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        $count=0;
        foreach ([0,50,300] as $hp) foreach ([false,true] as $sc)
        foreach ([false,true] as $wind) foreach ([false,true] as $equipment)
        foreach ([false,true] as $day) {
            $effects=['hp_act'=>1,'hp_ps'=>$hp];
            if ($sc) $effects['sc_act']=1;
            if ($wind) $effects['vtr_act']=1;
            if ($equipment) $effects['soiler_act']=20;
            if ($day) $effects['dexp']=1;
            $expected=10*(1+($hp+($sc?100:0)+($wind?300:0)+($equipment?20:0))/100)*($day?2:1);
            self::assertEqualsWithDelta($expected, experience_work(10, $effects, 'soiler_act', true), 0.000001);
            self::assertEqualsWithDelta($expected, (float)experience_work_exact(10, $effects, 'soiler_act', true), 0.000001);
            $count++;
        }
        self::assertSame(48, $count);
        self::assertSame(7.5, experience_work(5, ['hp_act'=>1,'hp_ps'=>50], 'irregate_act', true));
        self::assertSame(10.0, experience_work(10, ['vtr_act'=>1], 'irregate_act', false));
        self::assertSame(22.0, experience_work(10, ['hp_act'=>1,'hp_ps'=>50,'irregate_act'=>10,'shmel_act'=>1], 'irregate_act', true));
    }
    public function testExactWorkPreservesLargeFractionAndSignedEffects(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        self::assertSame('27021597764222979.370368', experience_work_exact('9007199254740993.123456', ['hp_act'=>1,'hp_ps'=>50,'dexp'=>1], 'soiler_act', true));
        self::assertSame('-1', experience_compose_exact('1',[-200],false));
    }
}
