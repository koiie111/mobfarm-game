<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class AnimalBulkPurchaseTest extends \PHPUnit\Framework\TestCase
{
    public static function kinds(): array { return [['pet'],['tree']]; }
    private function runPurchase(string $kind,string $mode): array
    {
        $cmd=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/bulk/purchase.php').' '.escapeshellarg($kind).' '.escapeshellarg($mode);
        exec($cmd,$out,$status);
        self::assertSame(0,$status);
        $result=json_decode(implode("\n",$out),true);
        self::assertIsArray($result);
        return $result;
    }
    #[DataProvider('kinds')]
    public function testCurrentBalanceOverridesStaleSnapshot(string $kind): void
    {
        [$money,$rows]=$this->runPurchase($kind,'stale_money');
        self::assertSame(800,(int)$money);
        self::assertSame([1,1,9,0],array_map('intval',array_column($rows,'id_pet')));
        self::assertSame(123456,(int)$rows[0]['time_money']);
    }
    #[DataProvider('kinds')]
    public function testCurrentLevelIsRequired(string $kind): void
    {
        foreach (['stale_level','restricted'] as $mode) {
        [$money,$rows]=$this->runPurchase($kind,$mode);
        self::assertSame(1000,(int)$money);
        self::assertSame([0,0,9,0],array_map('intval',array_column($rows,'id_pet')));
        }
    }
    #[DataProvider('kinds')]
    public function testCurrentPriceAndSetAreUsed(string $kind): void
    {
        [$money,$rows]=$this->runPurchase($kind,'price');
        self::assertSame(600,(int)$money);
        self::assertSame([1,1,9,0],array_map('intval',array_column($rows,'id_pet')));
        [$money,$rows]=$this->runPurchase($kind,'slots');
        self::assertSame(700,(int)$money);
        self::assertSame([1,1,9,0,1],array_map('intval',array_column($rows,'id_pet')));
    }
    #[DataProvider('kinds')]
    public function testPartialBalanceAndWriteFailureChangeNothing(string $kind): void
    {
        [$money,$rows,$short]=$this->runPurchase($kind,'low');
        self::assertSame('150.500000',$money);
        self::assertSame(50,(int)ceil($short));
        self::assertSame([0,0,9,0],array_map('intval',array_column($rows,'id_pet')));
        [$money,$rows]=$this->runPurchase($kind,'fail');
        self::assertSame(1000,(int)$money);
        self::assertSame([0,0,9,0],array_map('intval',array_column($rows,'id_pet')));
    }
}
