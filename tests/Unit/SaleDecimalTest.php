<?php
require_once __DIR__.'/../../inc/lib/wallet.php';
require_once __DIR__.'/../../inc/lib/sale_decimal.php';

final class SaleDecimalTest extends \PHPUnit\Framework\TestCase
{
    public function testPricesAndFractionsDoNotLoseUnits(): void
    {
        self::assertSame('10',sale_floor_ratio('10','3','3'));
        self::assertSame('9007199254740993',sale_floor_ratio('9007199254740993','1','1'));
        self::assertSame('33333333333333333333333333333333333333333333333333',sale_floor_ratio(str_repeat('9',50),'1','3'));
        self::assertSame('9',sale_floor_ratio('9.999999','1','1'));
        self::assertSame('12',sale_floor_ratio('100','12.5','100'));
        self::assertSame('1',sale_floor_ratio('1','2','3',2));
        self::assertSame('1',sale_floor_ratio('0.000001','1000000','1'));
        self::assertSame('0',sale_floor_ratio('0','1','3'));
    }
    public function testLargeIntermediateDoesNotOverflow(): void
    {
        $max=str_repeat('9',65);
        self::assertSame($max,sale_floor_ratio($max,$max,$max));
    }
    public function testRejectsZeroDenominatorAndNegative(): void
    {
        try { sale_floor_ratio('1','1','0'); self::fail('Expected division refusal'); } catch (InvalidArgumentException $e) { self::assertNotSame('', $e->getMessage()); }
        $this->expectException(InvalidArgumentException::class); sale_floor_ratio('-1','1','1');
    }
    public function testRejectsResultBeyondWalletRange(): void
    {
        $this->expectException(RuntimeException::class); sale_floor_ratio(str_repeat('9',65),'2','1');
    }
}
