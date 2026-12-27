<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../inc/lib/beds.php';

final class BedConfigTest extends TestCase
{
    public function testRoutesUseSeparateCatalogsAndTokenScopes(): void
    {
        foreach ([
            'ground' => ['myfarm','farm','kolhoz_ground','id_plant','kolhoz_plant'],
            'polka2' => ['mycellar','cellar','kolhoz_polka2','id_plant2','kolhoz_plant2'],
            'ground_f' => ['f_myfarm','pond','kolhoz_ground_f','id_plant','kolhoz_fish'],
        ] as $name => $expected) {
            $cfg = bed_config($name);
            self::assertSame($expected, [$cfg['route'],$cfg['prefix'],$cfg['table'],$cfg['plant_column'],$cfg['catalog']]);
        }
        $this->expectException(InvalidArgumentException::class);
        bed_config('ground_sh');
    }

    public function testOnlyPresentEffectsArePassed(): void
    {
        self::assertSame(['hp_act'=>0,'dexp'=>1], bed_effects(['ku'=>[], 'hp_act'=>0,'dexp'=>1,'db'=>null]));
    }
}
