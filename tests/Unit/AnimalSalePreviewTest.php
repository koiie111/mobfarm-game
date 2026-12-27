<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/lib/animal_sale.php';
final class AnimalSalePreviewTest extends TestCase
{
    public function testHalfAndLimit(): void
    {
        self::assertSame(50, animal_sale_preview('101'));
        self::assertSame(0, animal_sale_preview('1'));
        self::assertSame(4503599627370495, animal_sale_preview('9007199254740991'));
        self::assertNull(animal_sale_preview('9007199254740992'));
        self::assertNull(animal_sale_preview('-1'));
    }
}
