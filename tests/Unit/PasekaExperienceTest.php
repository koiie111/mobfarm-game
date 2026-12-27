<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PasekaExperienceTest extends TestCase
{
    public function testCalendarDoublesExactDiamondReward(): void
    {
        require_once __DIR__ . '/../../inc/lib/paseka.php';
        self::assertSame(100000000, paseka_extract_reward(false));
        self::assertSame(200000000, paseka_extract_reward(true));
    }
}
