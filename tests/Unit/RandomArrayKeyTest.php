<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/lib/random_key.php';

final class RandomArrayKeyTest extends TestCase
{
    public function testSparseIntegerAndStringKeysKeepTheirTypes(): void
    {
        self::assertSame(99,random_array_key([99=>'a']));
        self::assertSame('овощ',random_array_key(['овощ'=>'a']));
        $values=[-10=>'x',42=>'y','abc'=>'z'];
        for ($i=0;$i<100;$i++) self::assertArrayHasKey(random_array_key($values),$values);
    }

    public function testEmptyArrayKeepsValueError(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('array_rand(): Argument #1 ($array) cannot be empty');
        random_array_key([]);
    }
}
