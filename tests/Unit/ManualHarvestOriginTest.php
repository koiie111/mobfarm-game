<?php

declare(strict_types=1);

final class ManualHarvestOriginTest extends PHPUnit\Framework\TestCase
{
    private function harvest(string $domain, string $mode): array
    {
        $process=proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=0', __DIR__.'/../Support/warehouse/harvest_origin.php', $domain, $mode], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
        self::assertIsResource($process);
        $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($process), $err);
        $result=json_decode($out, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($result);
        return $result;
    }

    public function testHarvestPreservesOriginAndSeparatesStock(): void
    {
        foreach (['farm','pond'] as $domain) {
            foreach ([
                'new'=>[10,'0',1], 'empty_own'=>[10,'0',1], 'empty_purchased'=>[10,'0',1], 'empty_unknown'=>[10,'0',1],
                'own'=>[15,'0',1], 'purchased'=>[15,'1',0], 'unknown'=>[15,null,0],
            ] as $mode=>[$count,$shop,$eligible]) {
                $case=$domain.' '.$mode;
                $row=$this->harvest($domain,$mode);
                self::assertSame([true,10], $row['result'], $case);
                self::assertFalse($row['failed'], $case);
                self::assertSame((string)$count, (string)$row['row']['count'], $case);
                self::assertSame($shop, $row['row']['shop']===null ? null : (string)$row['row']['shop'], $case);
                self::assertSame('0', (string)$row['row']['arena'], $case);
                self::assertSame($domain==='pond' ? '1' : '0', (string)$row['row']['fish'], $case);
                self::assertSame($eligible, $row['eligible'], $case);
                self::assertSame(0, $row['ground'], $case);
                self::assertSame(77, $row['sentinel'], $case);
                self::assertSame($domain==='pond' ? 66 : null, $row['otherFish'], $case);
                self::assertSame($domain==='farm' ? 1 : 0, $row['claims'], $case);
                self::assertSame($domain==='pond', $row['tokenRetained'], $case);
            }
        }
    }

    public function testFailureRollsBackOriginAndFarmClaim(): void
    {
        foreach (['farm','pond'] as $domain) {
            $row=$this->harvest($domain,'rollback');
            self::assertTrue($row['failed'], $domain);
            self::assertNull($row['result'], $domain);
            self::assertSame('5', (string)$row['row']['count'], $domain);
            self::assertSame('1', (string)$row['row']['shop'], $domain);
            self::assertSame(5, $row['ground'], $domain);
            self::assertSame(0, $row['claims'], $domain);
            self::assertTrue($row['tokenRetained'], $domain);
            self::assertSame(77, $row['sentinel'], $domain);
            self::assertSame($domain==='pond' ? 66 : null, $row['otherFish'], $domain);
        }
    }
}
