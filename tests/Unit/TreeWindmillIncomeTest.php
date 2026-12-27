<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class TreeWindmillIncomeTest extends TestCase
{
    public function testWindmillMultipliesFullIncomeIncludingConveyor(): void
    {
        require_once __DIR__ . '/../../inc/lib/tree_income.php';
        self::assertSame(1.0, tree_income_multiplier(1.0, 0, 100));
        self::assertSame(1.5, tree_income_multiplier(1.5, 100, 100));
        self::assertSame(4.0, tree_income_multiplier(1.0, 101, 100));
        self::assertSame(6.0, tree_income_multiplier(1.5, 101, 100));
    }
}
