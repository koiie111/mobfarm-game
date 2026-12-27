<?php
declare(strict_types=1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class PetRedirectProbeTest extends TestCase
{
    public static function actions(): array
    {
        return [['NoZags','Предложения отклонено',1],['YesZags','Предложения принято',3],['Razvod','Вы разведены',2]];
    }
    #[DataProvider('actions')]
    public function testRedirectCompletesWritesAndMessageButStopsRendering(string $action,string $message,int $writes): void
    {
        $p=proc_open([PHP_BINARY,__DIR__.'/../Support/pet/redirect_probe.php',$action],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        self::assertSame(0,proc_close($p),$err);
        [$status,$flash,$queries,$issued,$foot,$csrf]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
        self::assertSame(302,$status);self::assertSame($message,$flash);self::assertCount($writes,$queries);
        if ($action==='NoZags') self::assertStringContainsString('DELETE FROM `Grey_Pet_Zags`',$queries[0]['sql']);
        elseif ($action==='YesZags') {
            self::assertStringContainsString('UPDATE `Grey_Pet`',$queries[0]['sql']);
            self::assertStringContainsString('UPDATE `Grey_Pet`',$queries[1]['sql']);
            self::assertStringContainsString('DELETE FROM `Grey_Pet_Zags`',$queries[2]['sql']);
        } else {
            self::assertSame([4,3],$queries[0]['args']);
            self::assertStringContainsString('UPDATE `Grey_Pet`',$queries[1]['sql']);
        }
        self::assertSame(0,$issued);self::assertFalse($foot);self::assertSame(1,$csrf);
    }
}
