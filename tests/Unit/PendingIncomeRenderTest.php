<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
require_once __DIR__.'/../../inc/lib/pending_income.php';

final class PendingIncomeRenderTest extends TestCase
{
    public function testMoneyRendersExactDecimalWithoutDatabaseWrites(): void
    {
        $process=proc_open([PHP_BINARY,__DIR__.'/../Support/pending_income/render.php'], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $output=stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0,proc_close($process),$error);
        self::assertSame("OK\n",$output);
    }
    public function testIntegerDecimalAndFloatFloorSemantics(): void
    {
        self::assertSame('9007199254740993', pending_income_floor('9007199254740993.9'));
        self::assertSame('-3', pending_income_floor('-2.01'));
        self::assertSame('2', pending_income_floor(2.9));
        self::assertSame('-3', pending_income_floor(-2.01));
        self::assertSame('900719925474099', pending_income_tax('9007199254740993', '10'));
        self::assertSame('-1', pending_income_tax('-0.1', '0.1'));
        self::assertSame('3', pending_income_tax('12.5', '25'));
        self::assertSame((string)floor((123.4/100)*7.5), pending_income_tax(123.4,7.5));
    }

}
