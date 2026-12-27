<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class FoodExperienceTest extends TestCase
{
    public function testAnimalAndTreeBonusesAreAdditiveBeforeCalendar(): void
    {
        require_once __DIR__ . '/../../inc/lib/manual_pet_food.php';
        require_once __DIR__ . '/../../inc/lib/manual_tree_food.php';
        self::assertSame('10', manual_pet_food_rating(10, []));
        self::assertSame('50', manual_pet_food_rating(10, ['sc_act'=>1,'vtr_act'=>1]));
        self::assertSame('104', manual_pet_food_rating(10, ['sc_act'=>1,'vtr_act'=>1,'fooder_act'=>10,'shmel_act'=>1,'dexp'=>1]));
        self::assertSame('52', manual_tree_food_rating(10, ['sc_act'=>1,'vtr_act'=>1,'fooder_act2'=>10,'shmel_act'=>1], false));
        self::assertSame('25', manual_tree_food_rating(10, ['vet_act'=>1,'vet_ps_r'=>150], false));
        self::assertSame('30', manual_tree_food_rating(10, ['vet_act'=>1,'ydob_ps_r'=>200], true));
    }
}
