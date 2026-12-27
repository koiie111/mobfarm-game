<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ExperienceComposeTest extends TestCase
{
    public function testFortyEightCombinationsKeepOneBaseAndDoubleTheWholeResult(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        $checked=0;
        foreach ([0, 50, 300] as $hydro) foreach ([false,true] as $scarecrow)
        foreach ([false,true] as $windmill) foreach ([false,true] as $equipment)
        foreach ([false,true] as $calendar) {
            $bonuses=[$hydro, $scarecrow ? 100 : 0, $windmill ? 300 : 0, $equipment ? 20 : 0];
            $expected=10 * (1 + array_sum($bonuses) / 100) * ($calendar ? 2 : 1);
            self::assertEqualsWithDelta($expected, experience_compose(10, $bonuses, $calendar), 0.000001);
            self::assertSame((string)(($expected / 10) * 100000000), exp_multiplier($bonuses, $calendar));
            self::assertSame((string)$expected, experience_compose_exact('10', $bonuses, $calendar));
            $checked++;
        }
        self::assertSame(48, $checked);
        self::assertSame('-200000000', exp_multiplier([-200], true));
        self::assertSame('100000001', exp_multiplier(['0.000001'], false));
        self::assertSame(40.0, experience_compose(10, [300], false));
        self::assertSame(7.5, experience_compose(5, [50], false));
    }

    public function testPetFoodUsesAdditiveScarecrowAndWindmill(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        require_once __DIR__ . '/../../inc/lib/manual_pet_food.php';
        self::assertSame('50', manual_pet_food_rating(10, ['sc_act'=>1,'vtr_act'=>1]));
        self::assertSame(50.0, experience_compose(10, [100,300], false));
    }
    public function testSchoolAddsOneHundredPercentBeforeCalendar(): void
    {
        require_once __DIR__ . '/../../inc/lib/manual_pet_food.php';
        self::assertSame('40', manual_pet_food_rating('10', ['school_act'=>1,'dexp'=>1]));
        self::assertSame('40', experience_work_exact('10', ['school_act'=>1,'dexp'=>1], 'soiler_act', true));
    }

    public function testUniversalBonusesFollowDescriptions(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        $effects=['sc_act'=>1,'vtr_act'=>1,'drakon_act'=>1,'school_act'=>1,'lib_act'=>1];
        self::assertSame('190', experience_universal('10',$effects,true));
    }

    public function testExactCompositionAndAdditionPreserveLargeFractionalValues(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        self::assertSame('90071992547409921.25001', experience_compose_exact('9007199254740992.125001', [300,100], true));
        self::assertSame('18014398509481984.250002', experience_add('9007199254740992.125001','9007199254740992.125001'));
        self::assertSame('0.000002', experience_compose_exact('0.000001', [50], false));
        self::assertSame('-0.5', experience_add('-1','0.5'));
        self::assertSame('-1', experience_compose_exact('1',[-200],false));
        self::assertSame('18014398509481986.25', experience_product('9007199254740993.125',2));
        self::assertSame('0.000002', experience_product('0.000001','1.5'));
        self::assertSame('18014398509481986.25', experience_multiply('9007199254740993.125',2));
        self::assertSame('9007199254740993', experience_floor('9007199254740993.9'));
        self::assertSame('-2', experience_floor('-1.1'));
    }

    public function testUnsafeFloatMagnitudeIsRejected(): void
    {
        require_once __DIR__ . '/../../inc/lib/experience.php';
        $this->expectException(RangeException::class);
        experience_compose(4503599627370496.0, [], true);
    }

}
