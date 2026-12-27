<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../inc/lib/helicopter_rent.php';

final class HelicopterWaitTest extends TestCase
{
    public function testPreservesRoundedHoursAndTruncatedMinutes(): void
    {
        foreach ([[7,7,1,60], [1,7,1,8], [6,7,1,51], [1,9,1,6], [18,9,1,120], [0,7,1,0]] as [$users,$type,$machines,$expected]) {
            self::assertSame($expected, helicopter_wait_minutes($users, $type, $machines));
        }
        for ($users = 0; $users <= 250; $users++) {
            foreach ([7,9] as $type) {
                for ($machines = 1; $machines <= 12; $machines++) {
                    $rounded = round($users / ($type * $machines), 2);
                    [$hours, $fraction] = array_pad(explode('.', (string)$rounded), 2, '0');
                    $fraction = str_pad($fraction, 2, '0');
                    $expected = (int)$hours * 60 + (int)floor((int)$fraction / (100 / 60));
                    self::assertSame($expected, helicopter_wait_minutes($users, $type, $machines));
                }
            }
        }
    }

    public function testEmptyFleetIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        helicopter_wait_minutes(1, 7, 0);
    }
}
