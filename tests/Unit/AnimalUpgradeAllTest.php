<?php
use PHPUnit\Framework\Attributes\DataProvider;

final class AnimalUpgradeAllTest extends \PHPUnit\Framework\TestCase
{
    public static function kinds(): array { return [['pet'],['tree']]; }
    private function upgrade(string $kind,string $mode): array
    {
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../Support/upgrade/purchase.php').' '.escapeshellarg($kind).' '.escapeshellarg($mode),$out,$status);
        self::assertSame(0,$status);
        $result=json_decode(implode("\n",$out),true);
        self::assertIsArray($result);
        return $result;
    }
    #[DataProvider('kinds')]
    public function testCurrentLevelAndBalanceDeterminePrice(string $kind): void
    {
        foreach (['normal'=>461000,'stale_money'=>461000,'level'=>480000] as $mode=>$expected) {
            [$money,$rows]=$this->upgrade($kind,$mode);
            self::assertSame($expected,(int)$money,$mode);
            self::assertSame([20,18,18,20],array_map('intval',array_column($rows,'level')));
        }
    }
    #[DataProvider('kinds')]
    public function testShortageIsPositiveAndExact(string $kind): void
    {
        foreach (['low','stale_low'] as $mode) {
            [$money,$rows,$short]=$this->upgrade($kind,$mode);
            self::assertSame('20000.500000',$money);
            self::assertSame(18,(int)$rows[0]['level']);
            self::assertSame('18999.500000',(string)$short,$mode);
        }
    }
    #[DataProvider('kinds')]
    public function testIneligibleAndFailedWritesDoNotCharge(string $kind): void
    {
        foreach (['sold','empty','foreign','max','fail'] as $mode) {
            [$money,$rows,,$failed]=$this->upgrade($kind,$mode);
            self::assertSame(500000,(int)$money,$mode);
            self::assertSame([18,18,18,20],array_map('intval',array_column($rows,'level')));
            self::assertSame($mode==='fail',$failed);
        }
    }
}
