<?php
require_once __DIR__.'/../../inc/lib/bed_seat.php';

final class BedSeatRatingTest extends \PHPUnit\Framework\TestCase
{
    public function testSingleFarmIncludesLaboratoryAndPersonalBonus(): void
    {
        $cfg=['pond'=>false,'cellar'=>false];
        $effects=['seeder_act'=>10, 'shmel_act'=>1, 'opyt1_act'=>1, 'dexp'=>1];
        self::assertSame('290', bed_seat_rating(['rating'=>100], $cfg, ['opyt1'=>15], $effects, '2'));
        self::assertSame('240', bed_seat_rating(['rating'=>100], $cfg, ['opyt1'=>15], $effects, null));
    }

    public function testCellarAndPondUseTheirOwnEquipment(): void
    {
        $effects=['seeder2_act'=>12, 'seeder_f_act'=>'17.5', 'school_act'=>1];
        self::assertSame('212', bed_seat_rating(['rating'=>100], ['pond'=>false,'cellar'=>true], [], $effects, null));
        self::assertSame('217.5', bed_seat_rating(['rating'=>100], ['pond'=>true,'cellar'=>false], [], $effects, null));
    }
}
