<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class TreegroundInitNonceProbeTest extends TestCase
{
    private function probe(string $mode,int $count): array
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/slots/tree_init_probe.php',$mode,(string)$count],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err); return json_decode($out,true,512,JSON_THROW_ON_ERROR);
    }
    public function testOnlyMissingInitialTreegroundsAreAdded(): void
    {
        foreach ([0,2,4] as $count) { [$state]=$this->probe('init',$count);self::assertSame(4,$state['count']); }
    }
    public function testBuyUsesInitialCountAndReplayNeverInitializes(): void
    {
        foreach ([0,2,4] as $count) { [$state,$priceCount]=$this->probe('buy',$count);self::assertSame(['count'=>5,'rubies'=>90],$state);self::assertSame(4,$priceCount); }
        [$state,,$status]=$this->probe('repeat',4);self::assertSame(['count'=>1,'rubies'=>90],$state);self::assertSame(409,$status);
    }
    public function testInsufficientFundsRollBackInitialSlots(): void
    {
        [$state,$priceCount]=$this->probe('low',0);
        self::assertSame(['count'=>0,'rubies'=>1],$state);
        self::assertSame(4,$priceCount);
    }
    public function testCompoundRequestDoesNotInitialize(): void
    {
        [$state,,$status]=$this->probe('compound',0);self::assertSame(0,$state['count']);self::assertSame(400,$status);
    }
}
