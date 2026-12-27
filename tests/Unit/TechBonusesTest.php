<?php

use PHPUnit\Framework\TestCase;

final class TechBonusesTest extends TestCase
{
    public function testTimedAndCollectiveEffectsKeepTheirValuesAndPresence(): void
    {
        require_once __DIR__.'/../../inc/lib/tech.php';
        $ku=['level'=>20,'time_drakon'=>101,'time_yastreb'=>100,'time_shmel'=>101,
            'hydropinics_time'=>101,'hydropinics_type'=>500,'scarecrow_time'=>0,'vetriak_time'=>101,
            'soiler'=>2,'seeder_f'=>7,'conveyor2'=>1,'conveyor3'=>12];
        $mc=['soil'=>2,'irrigate'=>3,'school'=>1,'vet'=>2,'bank'=>1,'lib'=>1,'greenhouse'=>2];
        $tech=tech_bonuses($ku,$mc,100);
        self::assertSame(1,$tech['drakon_act']); self::assertArrayNotHasKey('yastreb_act',$tech);
        self::assertSame(1,$tech['shmel_act']); self::assertSame(500,$tech['hp_ps']);
        self::assertArrayNotHasKey('sc_act',$tech); self::assertSame(1,$tech['vtr_act']);
        self::assertSame(22.0,$tech['soiler_act']); self::assertSame(80,$tech['seeder_f_act']);
        self::assertSame(35,$tech['seeder_f_act_skid']); self::assertSame(560,$tech['conveyor_act3']);
        self::assertSame(30,$tech['mc_hp_ps']); self::assertSame(1,$tech['school_act']);
        self::assertSame(50,$tech['vet_ps_r']); self::assertSame(5,$tech['payment_ps']);
        self::assertSame(1,$tech['lib_act']); self::assertSame(40,$tech['greenhouse_ps']);
    }

    public function testInactiveFlagsDoNotLeakAcrossPlayersInEitherOrder(): void
    {
        require_once __DIR__.'/../../inc/lib/tech.php';
        $active=['hydropinics_time'=>101,'hydropinics_type'=>300,'scarecrow_time'=>101,'irregate'=>2];
        $empty=[];
        foreach ([[$active,$empty],[$empty,$active]] as [$first,$second]) {
            $one=tech_bonuses($first,null,100); $two=tech_bonuses($second,null,100);
            $inactive=$first===$empty?$one:$two; $enabled=$first===$active?$one:$two;
            self::assertArrayNotHasKey('hp_act',$inactive); self::assertArrayNotHasKey('sc_act',$inactive);
            self::assertArrayNotHasKey('irregate_act',$inactive); self::assertSame(300,$enabled['hp_ps']);
            self::assertSame(1,$enabled['sc_act']); self::assertSame(20,$enabled['irregate_act']);
        }
    }

    public function testLegacyDependenciesArePreservedWithoutInventingBonuses(): void
    {
        require_once __DIR__.'/../../inc/lib/tech.php';
        $none=tech_bonuses(['irregate'=>8,'conveyor3'=>12],null,100);
        self::assertArrayNotHasKey('irregate_act',$none);
        self::assertArrayNotHasKey('conveyor_act3',$none);
        $flowerbed=tech_bonuses(['irregate'=>9,'flowerbed'=>8],null,100);
        self::assertSame(100,$flowerbed['irregate_act']);
        $context=tech_bonuses(['irregate'=>9],null,100,['fb'=>8]);
        self::assertSame(100,$context['irregate_act']);
    }
    public function testOutOfRangeLevelsKeepLegacyResultsWithoutWarnings(): void
    {
        require_once __DIR__.'/../../inc/lib/tech.php';
        $warnings=[];
        set_error_handler(static function (int $severity,string $message) use (&$warnings): bool { $warnings[]=$message; return true; });
        try {
            $tech=tech_bonuses(['soiler'=>21,'soiler_sh'=>13,'irregate'=>9],['soil'=>1],100);
        } finally { restore_error_handler(); }
        self::assertSame([],$warnings);
        self::assertSame(0,$tech['soiler_act']);
        self::assertSame(0,$tech['soiler_s_act']);
        self::assertArrayNotHasKey('soiler_sh_act',$tech);
        self::assertArrayNotHasKey('irregate_act',$tech);
    }

    public function testLegacyIncludeExportsFlagsWithExplicitCallerContext(): void
    {
        $ku=['irregate'=>9, 'scarecrow_time'=>101]; $mc=false; $time=100; $fb=8;
        include __DIR__.'/../../inc/tehnika.php';
        self::assertSame(100,$irregate_act);
        self::assertSame(1,$sc_act);
        self::assertFalse(isset($hp_act));
    }

}
